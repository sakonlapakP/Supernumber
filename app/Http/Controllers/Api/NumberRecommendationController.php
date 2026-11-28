<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public numerology endpoint — recommends available (for-sale) catalog numbers.
 * Powers the "เบอร์ที่แนะนำ" section on partner sites (Phayakorn).
 */
class NumberRecommendationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
            'service_type' => ['nullable', 'string', 'in:postpaid,prepaid'],
        ]);

        $limit = $data['limit'] ?? 6;
        $topic = trim((string) ($data['topic'] ?? ''));
        $serviceType = $data['service_type'] ?? null;

        $numbers = PhoneNumber::query()
            ->with('package')
            ->available()
            ->supportedNetwork()
            ->when(
                $topic !== '' && array_key_exists($topic, PhoneNumber::TOPIC_ICON_MAP),
                fn ($query) => $query->forTopic($topic)
            )
            ->when($serviceType !== null, fn ($query) => $query->ofServiceType($serviceType))
            ->inRandomOrder()
            ->limit($limit)
            ->get()
            ->map(fn (PhoneNumber $number): array => [
                'phone' => $number->phone_number,
                'formatted' => $number->formatted_number,
                'service_type' => $number->service_type,
                'service_type_label' => $number->service_type_label,
                'network' => $number->network_code,
                'network_label' => $number->network_label,
                'tier_label' => $number->tier_label,
                'price_label' => $number->offer_label,
                'topics' => $number->supported_topic_icons,
            ])
            ->values();

        return response()->json([
            'numbers' => $numbers,
            'count' => $numbers->count(),
            'powered_by' => 'Supernumber',
        ]);
    }
}
