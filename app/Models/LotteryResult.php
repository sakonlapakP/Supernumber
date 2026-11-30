<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

use App\Traits\UnixTimestampSerializable;

class LotteryResult extends Model
{
    use \App\Traits\UnixTimestampSerializable;

    public const SLUG_PATTERN = '/^thai-goverment-lottery-(\d{4})(\d{2})(first|second|third)$/';

    protected $fillable = [
        'draw_date',
        'source_draw_date',
        'source_draw_date_text',
        'is_complete',
        'fetched_at',
        'source_payload',
    ];

    protected function casts(): array
    {
        return [
            'is_complete' => 'boolean',
            'fetched_at' => 'datetime',
            'source_payload' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }


    protected function drawDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $this->asDateOnlyCarbon($value),
            set: fn (mixed $value): ?string => $this->normalizeDateOnly($value),
        );
    }

    protected function sourceDrawDate(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?Carbon => $this->asDateOnlyCarbon($value),
            set: fn (mixed $value): ?string => $this->normalizeDateOnly($value),
        );
    }

    public function prizes(): HasMany
    {
        return $this->hasMany(LotteryResultPrize::class)->orderBy('position')->orderBy('id');
    }

    public static function roundForDay(int $day): string
    {
        if ($day <= 15) {
            return 'first';
        }

        if ($day >= 28) {
            return 'third';
        }

        return 'second';
    }

    public static function slugForDate(DateTimeInterface $date): string
    {
        $carbon = Carbon::instance($date);

        return sprintf(
            'thai-goverment-lottery-%s%s%s',
            $carbon->format('Y'),
            $carbon->format('m'),
            self::roundForDay((int) $carbon->format('j'))
        );
    }

    public static function isLotterySlug(?string $slug): bool
    {
        $normalized = Str::lower(trim((string) $slug));

        return $normalized === 'thai-goverment-lottery-latest-results'
            || preg_match(self::SLUG_PATTERN, $normalized) === 1;
    }

    public static function matchesRound(Carbon $date, string $round): bool
    {
        return self::roundForDay((int) $date->format('j')) === $round;
    }

    public static function findForSlug(?string $slug, bool $withPrizes = true): ?self
    {
        if (! Schema::hasTable('lottery_results')) {
            return null;
        }

        if ($withPrizes && ! Schema::hasTable('lottery_result_prizes')) {
            return null;
        }

        $normalized = Str::lower(trim((string) $slug));

        $latestResultQuery = self::query()
            ->when($withPrizes, fn ($query) => $query->with('prizes'))
            ->orderByRaw('COALESCE(source_draw_date, draw_date) DESC')
            ->orderByDesc('fetched_at')
            ->orderByDesc('id');

        if ($normalized === 'thai-goverment-lottery-latest-results') {
            return (clone $latestResultQuery)->first();
        }

        if (preg_match(self::SLUG_PATTERN, $normalized, $matches) !== 1) {
            return null;
        }

        $year = (int) ($matches[1] ?? 0);
        $month = (int) ($matches[2] ?? 0);
        $round = (string) ($matches[3] ?? '');

        return (clone $latestResultQuery)
            ->where(function ($query) use ($year, $month): void {
                $query->where(function ($q) use ($year, $month): void {
                    $q->whereYear('draw_date', $year)->whereMonth('draw_date', $month);
                })->orWhere(function ($q) use ($year, $month): void {
                    $q->whereYear('source_draw_date', $year)->whereMonth('source_draw_date', $month);
                });
            })
            ->get()
            ->first(function (self $result) use ($year, $month, $round): bool {
                $drawDate = $result->source_draw_date ?? $result->draw_date;

                if ($drawDate === null) {
                    return false;
                }

                return (int) $drawDate->format('Y') === $year
                    && (int) $drawDate->format('n') === $month
                    && self::matchesRound($drawDate, $round);
            });
    }

    /**
     * Extract trimmed prize numbers for a GLO payload key (e.g. first, second, third, fourth, fifth, near1, last3f, last3b, last2).
     *
     * @return array<int, string>
     */
    public function extractPayloadPrizeNumbers(string $key): array
    {
        $payload = is_array($this->source_payload) ? $this->source_payload : [];
        $data = data_get($payload, 'response.data') ?? data_get($payload, 'data', []);
        if (! is_array($data)) {
            return [];
        }

        $rawNumbers = data_get($data, "{$key}.number", []);
        if (is_scalar($rawNumbers)) {
            $rawNumbers = [$rawNumbers];
        }
        if (! is_array($rawNumbers)) {
            return [];
        }

        $numbers = [];
        foreach ($rawNumbers as $item) {
            $value = is_array($item) ? data_get($item, 'value') : $item;
            if (! is_scalar($value)) {
                continue;
            }
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                $numbers[] = $trimmed;
            }
        }

        return array_values(array_unique($numbers));
    }

    /**
     * @return array<int, string>
     */
    public static function deriveNearFirstNumbers(?string $firstPrize): array
    {
        $trimmed = trim((string) $firstPrize);

        if (preg_match('/^\d{6}$/', $trimmed) !== 1) {
            return [];
        }

        $value = (int) $trimmed;
        $prev = ($value + 999999) % 1000000;
        $next = ($value + 1) % 1000000;

        return [
            str_pad((string) $prev, 6, '0', STR_PAD_LEFT),
            str_pad((string) $next, 6, '0', STR_PAD_LEFT),
        ];
    }

    private function asDateOnlyCarbon(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value)->startOfDay();
    }

    private function normalizeDateOnly(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }

        if (is_numeric($value)) {
            return Carbon::createFromTimestamp((int) $value, 'UTC')
                ->timezone(config('app.timezone', 'Asia/Bangkok'))
                ->toDateString();
        }

        if (trim((string) $value) === '') {
            return null;
        }

        return Carbon::parse((string) $value)->toDateString();
    }
}
