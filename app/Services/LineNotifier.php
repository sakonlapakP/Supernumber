<?php

namespace App\Services;

use App\Models\LineNotificationLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class LineNotifier
{
    private const ALLOWED_EVENT_TYPES = [
        'lottery_completed',
        'admin_article_ready',
        'lottery_unavailable_after_retry',
        'rendering_error',
        'article_published',
        'article_shared',     // manual "แชร์ LINE" button on article edit page
        'estimate_submitted', // customer submitted the number estimate form
        'order_submitted',    // customer submitted a phone number order
        'contact_message',    // customer submitted the Contact Us form
    ];

    public function isConfigured(?string $destinationKey = null): bool
    {
        return $this->resolveToken() !== ''
            && $this->resolveDestinationId($destinationKey) !== '';
    }

    public function queueText(
        string $eventType,
        string $message,
        ?Model $notifiable = null,
        ?string $destinationKey = null,
    ): ?LineNotificationLog {
        if (! in_array($eventType, self::ALLOWED_EVENT_TYPES, true)) {
            Log::warning('LINE notification skipped - not in allowed event types', [
                'event_type' => $eventType,
                'message_preview' => mb_substr($message, 0, 100),
            ]);
            return null;
        }

        return $this->queueMessages(
            eventType: $eventType,
            messages: [
                [
                    'type' => 'text',
                    'text' => $message,
                ],
            ],
            notifiable: $notifiable,
            destinationKey: $destinationKey,
        );
    }

    public function queueMessages(
        string $eventType,
        array $messages,
        ?Model $notifiable = null,
        ?string $destinationKey = null,
    ): ?LineNotificationLog {
        if (! in_array($eventType, self::ALLOWED_EVENT_TYPES, true)) {
            Log::warning('LINE notification skipped - not in allowed event types', [
                'event_type' => $eventType,
                'message_count' => count($messages),
            ]);
            return null;
        }

        if (! Schema::hasTable('line_notification_logs')) {
            return null;
        }

        $messages = array_values($messages);
        $token = $this->resolveToken();
        $destinationId = $this->resolveDestinationId($destinationKey);

        if ($token === '' || $destinationId === '' || $messages === []) {
            Log::warning('LINE: Skipping notification. Config missing.', [
                'has_token' => $token !== '',
                'has_destination' => $destinationId !== '',
                'has_messages' => $messages !== [],
                'event' => $eventType
            ]);
            return null;
        }

        $payload = [
            'to' => $destinationId,
            'messages' => $messages,
        ];

        // Persist the exact payload before delivery so failed pushes remain auditable and retryable.
        $log = new LineNotificationLog();
        $log->forceFill([
            'event_type' => $eventType,
            'destination_key' => $destinationKey,
            'destination_id' => $destinationId,
            'status' => LineNotificationLog::STATUS_QUEUED,
            'message_preview' => $this->buildMessagePreview($messages),
            'request_payload' => $payload,
        ]);

        if ($notifiable) {
            $log->notifiable()->associate($notifiable);
        }

        $log->save();
        $this->deliverImmediately($log);
        $log->refresh();

        return $log;
    }

    public function queueBroadcastMessages(
        string $eventType,
        array $messages,
        ?Model $notifiable = null
    ): ?LineNotificationLog {
        if (! Schema::hasTable('line_notification_logs')) {
            return null;
        }

        $messages = array_values($messages);
        $token = $this->resolveToken();

        if ($token === '' || $messages === []) {
            Log::warning('LINE: Skipping broadcast. Config missing or empty messages.', [
                'has_token' => $token !== '',
                'has_messages' => $messages !== [],
                'event' => $eventType
            ]);
            return null;
        }

        $payload = [
            'messages' => $messages,
        ];

        $log = new LineNotificationLog();
        $log->forceFill([
            'event_type' => $eventType,
            'destination_key' => 'broadcast',
            'destination_id' => 'broadcast',
            'status' => LineNotificationLog::STATUS_QUEUED,
            'message_preview' => $this->buildMessagePreview($messages),
            'request_payload' => $payload,
        ]);

        if ($notifiable) {
            $log->notifiable()->associate($notifiable);
        }

        $log->save();
        $this->deliverImmediately($log);
        $log->refresh();

        return $log;
    }

    public function deliverLog(int $logId, int $attempt): void
    {
        if (! Schema::hasTable('line_notification_logs') || (app()->isLocal() && !app()->runningUnitTests())) {
            return;
        }

        $log = LineNotificationLog::query()->find($logId);

        if (! $log) {
            return;
        }

        $token = $this->resolveToken();

        if ($token === '') {
            $this->markPermanentFailure($log, $attempt, 'LINE channel access token is missing.');
            return;
        }

        $payload = (array) ($log->request_payload ?? []);
        $isBroadcast = $log->destination_id === 'broadcast';

        // Broadcast logs intentionally omit "to"; push logs must resolve a concrete destination.
        if (!$isBroadcast && ($payload['to'] ?? '') === '') {
            $payload['to'] = $log->destination_id ?: $this->resolveDestinationId($log->destination_key);
        }

        if (!$isBroadcast && ($payload['to'] ?? '') === '') {
            $this->markPermanentFailure($log, $attempt, 'LINE destination group is missing.');
            return;
        }

        $url = $isBroadcast
            ? 'https://api.line.me/v2/bot/message/broadcast'
            : 'https://api.line.me/v2/bot/message/push';

        try {
            $response = Http::timeout(10)
                ->retry(
                    (int) config('services.line.retry_times', 3),
                    (int) config('services.line.retry_sleep_ms', 1000),
                    null,
                    false
                )
                ->withToken($token)
                ->post($url, $payload);
        } catch (\Throwable $e) {
            $log->forceFill([
                'status' => LineNotificationLog::STATUS_FAILED,
                'attempts' => max((int) $log->attempts, $attempt),
                'error_message' => $e->getMessage(),
                'failed_at' => now(),
            ])->save();

            throw $e;
        }

        $log->forceFill([
            'attempts' => max((int) $log->attempts, $attempt),
            'response_status' => $response->status(),
            'response_payload' => $this->normalizeResponsePayload($response),
        ]);

        if ($response->successful()) {
            $log->forceFill([
                'status' => LineNotificationLog::STATUS_SENT,
                'sent_at' => now(),
                'failed_at' => null,
                'error_message' => null,
            ])->save();

            return;
        }

        $message = 'LINE returned HTTP ' . $response->status();

        $log->forceFill([
            'status' => LineNotificationLog::STATUS_FAILED,
            'error_message' => $message,
            'failed_at' => now(),
        ])->save();

        throw new RuntimeException($message);
    }

    private function resolveToken(): string
    {
        return trim((string) config('services.line.channel_access_token', ''));
    }

    private function resolveDestinationId(?string $destinationKey = null): string
    {
        if (config('services.line.test_mode', false)) {
            $adminId = trim((string) config('services.line.admin_user_id', ''));
            if ($adminId !== '') {
                // Test mode redirects all LINE traffic to one admin user to protect real groups.
                Log::info("LINE: Test mode active. Redirecting notification to Admin User ID [{$adminId}].");
                return $adminId;
            }
            
            Log::warning('LINE: Test mode active but LINE_ADMIN_USER_ID is empty. Falling back to normal routing.');
        }

        $defaultId = trim((string) config('services.line.group_id', ''));

        if ($destinationKey !== null) {
            $configured = trim((string) config("services.line.groups.{$destinationKey}", ''));

            if ($configured !== '') {
                return $configured;
            }
            
            // Log that we're falling back to default
            if ($defaultId !== '') {
                Log::info("LINE: Destination key [{$destinationKey}] not found. Falling back to default Group ID.");
            }
        }

        return $defaultId;
    }

    private function markPermanentFailure(LineNotificationLog $log, int $attempt, string $message): void
    {
        $log->forceFill([
            'status' => LineNotificationLog::STATUS_FAILED,
            'attempts' => max((int) $log->attempts, $attempt),
            'error_message' => $message,
            'failed_at' => now(),
        ])->save();
    }

    private function buildMessagePreview(array $messages): string
    {
        $parts = [];

        foreach ($messages as $message) {
            $type = (string) ($message['type'] ?? '');

            if ($type === 'text') {
                $parts[] = trim((string) ($message['text'] ?? ''));
                continue;
            }

            if ($type === 'image') {
                $parts[] = '[image] ' . trim((string) ($message['originalContentUrl'] ?? ''));
                continue;
            }

            $parts[] = '[' . ($type !== '' ? $type : 'message') . ']';
        }

        return mb_substr(trim(implode("\n\n", array_filter($parts))), 0, 2000);
    }

    private function normalizeResponsePayload(Response $response): array
    {
        $json = $response->json();

        if (is_array($json)) {
            return $json;
        }

        return [
            'body' => trim($response->body()),
        ];
    }

    private function deliverImmediately(LineNotificationLog $log): void
    {
        try {
            $this->deliverLog($log->id, 1);
        } catch (\Throwable $e) {
            Log::warning('LINE notification delivery failed.', [
                'line_notification_log_id' => $log->id,
                'event_type' => $log->event_type,
                'destination_key' => $log->destination_key,
                'destination_id' => $log->destination_id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
