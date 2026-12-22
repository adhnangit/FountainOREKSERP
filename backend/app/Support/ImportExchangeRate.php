<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Today's INR → LKR rate for new import POs. Fetched from a free public
 * rates feed (no API key) and cached for a few hours; the last good rate is
 * kept in system_settings so the module still works when the feed is down.
 * Users can always override the rate on a PO or a payment.
 */
class ImportExchangeRate
{
    private const CACHE_KEY = 'imports.inr_lkr_rate';
    private const SETTING_KEY = 'import_inr_lkr_rate';
    private const FEED = 'https://open.er-api.com/v6/latest/INR';

    /** Daily rates by date (no API key): main CDN first, then its mirror. */
    private const HISTORY_FEEDS = [
        'https://cdn.jsdelivr.net/npm/@fawazahmed0/currency-api@{date}/v1/currencies/inr.json',
        'https://{date}.currency-api.pages.dev/v1/currencies/inr.json',
    ];

    /**
     * The rate on a given day — for a payment made that day. Today (or a future
     * date) gives the live rate. A past day's rate never changes, so it is cached
     * for good; when no rate can be found, `rate` is null and the user types it.
     *
     * @return array{rate: float|null, date: string|null, source: string}
     */
    public static function forDate(string $date, bool $refresh = false): array
    {
        if ($date >= now()->toDateString()) {
            return self::current($refresh);
        }

        $key = self::CACHE_KEY . '.' . $date;
        if ($refresh) {
            Cache::forget($key);
        }
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        foreach (self::HISTORY_FEEDS as $feed) {
            try {
                $res = Http::timeout(6)->acceptJson()->get(str_replace('{date}', $date, $feed));
                $rate = (float) ($res->json('inr.lkr') ?? 0);
                if ($res->ok() && $rate > 0) {
                    $found = ['rate' => round($rate, 6), 'date' => $res->json('date') ?: $date, 'source' => 'historical'];
                    Cache::forever($key, $found);

                    return $found;
                }
            } catch (\Throwable $e) {
                // try the next feed
            }
        }

        $none = ['rate' => null, 'date' => $date, 'source' => 'unavailable'];
        Cache::put($key, $none, now()->addMinutes(15));

        return $none;
    }

    /** @return array{rate: float|null, date: string|null, source: string} */
    public static function current(bool $refresh = false): array
    {
        if ($refresh) {
            Cache::forget(self::CACHE_KEY);
        }

        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        try {
            $res = Http::timeout(6)->acceptJson()->get(self::FEED);
            $rate = (float) ($res->json('rates.LKR') ?? 0);
            if ($res->ok() && $rate > 0) {
                $date = $res->json('time_last_update_unix')
                    ? date('Y-m-d', (int) $res->json('time_last_update_unix'))
                    : now()->toDateString();
                $live = ['rate' => round($rate, 6), 'date' => $date, 'source' => 'live'];
                SystemSetting::set(self::SETTING_KEY, json_encode($live), null, 'imports');
                Cache::put(self::CACHE_KEY, $live, now()->addHours(6));

                return $live;
            }
        } catch (\Throwable $e) {
            // fall through to the last saved rate
        }

        // Feed down: serve the last good rate, and retry the feed in 15 minutes
        // rather than on every request (each failed try can take seconds).
        $saved = json_decode((string) SystemSetting::get(self::SETTING_KEY), true);
        $fallback = is_array($saved) && ($saved['rate'] ?? 0) > 0
            ? ['rate' => (float) $saved['rate'], 'date' => $saved['date'] ?? null, 'source' => 'saved']
            : ['rate' => null, 'date' => null, 'source' => 'unavailable'];
        Cache::put(self::CACHE_KEY, $fallback, now()->addMinutes(15));

        return $fallback;
    }
}
