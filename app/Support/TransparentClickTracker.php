<?php

namespace App\Support;

use App\Models\ClickTrackerEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Google Transparent Click Tracker layer (parallel to landing-tag fraud).
 * /click never runs fingerprint or bot scoring.
 */
final class TransparentClickTracker
{
    /** @var list<string> */
    public const REGISTRY_KEYS = [
        'cx_account',
        'cx_campaign',
        'cx_adgroup',
        'cx_creative',
        'cx_keyword',
        'cx_device',
        'cx_network',
        'cx_matchtype',
        'cx_placement',
    ];

    /** @var list<string> */
    public const DESTINATION_ALIASES = [
        'final_url',
        'url',
        'lpurl',
    ];

    /** @var array<string, list<string>> */
    public const REGISTRY_ALIASES = [
        'cx_campaign' => ['campaign_id', 'campaignid', 'gad_campaignid'],
        'cx_adgroup' => ['adgroup_id', 'adgroupid'],
        'cx_creative' => ['creative'],
        'cx_keyword' => ['keyword'],
        'cx_device' => ['device'],
        'cx_network' => ['network'],
        'cx_matchtype' => ['matchtype'],
        'cx_placement' => ['placement'],
    ];

    public static function mintId(): string
    {
        return 'CXTRK_'.strtoupper(bin2hex(random_bytes(8)));
    }

    public static function baseUrl(?string $override = null): string
    {
        if ($override !== null && trim($override) !== '') {
            return rtrim($override, '/');
        }

        $configured = rtrim((string) config('click-tracker.url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }

        return rtrim((string) config('app.url'), '/');
    }

    public static function landingUrl(Request $request): string
    {
        $queryString = (string) ($request->server->get('QUERY_STRING') ?? '');
        if ($queryString !== '' && self::hasAmbiguousDestinationKeys($queryString)) {
            return '';
        }

        $redirect = $request->query('redirect');

        if (! is_string($redirect)) {
            return '';
        }

        $redirect = trim($redirect);

        if ($redirect === '') {
            return '';
        }

        foreach (self::DESTINATION_ALIASES as $alias) {
            $value = $request->query($alias);

            if ($value === null) {
                continue;
            }

            if (! is_string($value) || trim($value) !== $redirect) {
                return '';
            }
        }

        return $redirect;
    }

    /**
     * Detect duplicate / array-style / case / encoded destination keys in raw QUERY_STRING.
     */
    public static function hasAmbiguousDestinationKeys(string $queryString): bool
    {
        $counts = [
            'redirect' => 0,
            'final_url' => 0,
            'url' => 0,
            'lpurl' => 0,
        ];
        $arrayStyle = false;

        foreach (explode('&', $queryString) as $pair) {
            if ($pair === '') {
                continue;
            }

            $rawKey = explode('=', $pair, 2)[0];
            $decoded = strtolower(rawurldecode(str_replace('+', ' ', $rawKey)));

            foreach (array_keys($counts) as $name) {
                if ($decoded === $name) {
                    $counts[$name]++;
                    continue 2;
                }

                if (str_starts_with($decoded, $name.'[')) {
                    $arrayStyle = true;
                    $counts[$name]++;
                    continue 2;
                }
            }
        }

        if ($arrayStyle) {
            return true;
        }

        if ($counts['redirect'] !== 1) {
            return true;
        }

        foreach (self::DESTINATION_ALIASES as $alias) {
            if ($counts[$alias] > 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    public static function registryFromRequest(Request $request): array
    {
        $out = [];
        foreach (self::REGISTRY_KEYS as $key) {
            $value = trim((string) $request->query($key, ''));
            if ($value !== '') {
                $out[$key] = Str::limit($value, 240, '');
            }
        }

        foreach (self::REGISTRY_ALIASES as $cxKey => $from) {
            if (isset($out[$cxKey])) {
                continue;
            }
            foreach ($from as $alias) {
                $value = trim((string) $request->query($alias, ''));
                if ($value !== '') {
                    $out[$cxKey] = Str::limit($value, 240, '');
                    break;
                }
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{click_id: ?string, click_id_type: ?string}
     */
    public static function clickIdFromParams(array $params): array
    {
        foreach (['gclid', 'gbraid', 'wbraid'] as $type) {
            $value = trim((string) ($params[$type] ?? ''));
            if ($value !== '') {
                return ['click_id' => $value, 'click_id_type' => $type];
            }
        }

        return ['click_id' => null, 'click_id_type' => null];
    }

    public static function cxtrkFromPayload(array $data): ?string
    {
        $direct = strtoupper(trim((string) ($data['cxtrk'] ?? '')));
        if (preg_match('/^CXTRK_[A-F0-9]{16}$/D', $direct)) {
            return $direct;
        }

        $url = trim((string) ($data['url'] ?? ''));
        if ($url === '') {
            return null;
        }
        $query = (string) parse_url($url, PHP_URL_QUERY);
        if ($query === '') {
            return null;
        }

        foreach (explode('&', $query) as $pair) {
            $parts = explode('=', $pair, 2);
            $key = rawurldecode(str_replace('+', ' ', $parts[0]));
            if (strcasecmp($key, 'cxtrk') !== 0) {
                continue;
            }
            $value = strtoupper(rawurldecode(str_replace('+', ' ', $parts[1] ?? '')));
            if (preg_match('/^CXTRK_[A-F0-9]{16}$/D', $value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public static function record(
        Request $request,
        array $params,
        string $landingUrl,
        string $cxtrkId,
        ?int $domainId,
        string $ip,
    ): ?ClickTrackerEvent {
        if (! Schema::hasTable('click_tracker_events')) {
            return null;
        }

        $click = self::clickIdFromParams($params);
        $registry = self::registryFromRequest($request);

        return ClickTrackerEvent::query()->create([
            'cxtrk_id' => $cxtrkId,
            'domain_id' => $domainId,
            'landing_url' => Str::limit($landingUrl, 2000, ''),
            'click_id' => $click['click_id'],
            'click_id_type' => $click['click_id_type'],
            'ip' => Str::limit($ip, 64, ''),
            'user_agent' => Str::limit((string) $request->userAgent(), 512, ''),
            'cx_account' => $registry['cx_account'] ?? null,
            'cx_campaign' => $registry['cx_campaign'] ?? null,
            'cx_adgroup' => $registry['cx_adgroup'] ?? null,
            'cx_creative' => $registry['cx_creative'] ?? null,
            'cx_keyword' => $registry['cx_keyword'] ?? null,
            'cx_registry' => $registry,
            'tracked_at' => now(),
        ]);
    }

    /**
     * Link a landing-page visit (tag ingest) back to the /click audit row.
     * Never reassigns domain/tenant ownership.
     *
     * @param  array<string, mixed>  $data
     */
    public static function joinLandingVisit(int $domainId, int $visitId, array $data): void
    {
        if (! Schema::hasTable('click_tracker_events') || $visitId <= 0 || $domainId <= 0) {
            return;
        }

        if (Schema::hasTable('visits')) {
            $ownsVisit = DB::table('visits')
                ->where('id', $visitId)
                ->where('domain_id', $domainId)
                ->exists();
            if (! $ownsVisit) {
                return;
            }
        }

        $now = now();
        $cxtrk = self::cxtrkFromPayload($data);

        if ($cxtrk !== null) {
            ClickTrackerEvent::query()
                ->where('cxtrk_id', $cxtrk)
                ->where('domain_id', $domainId)
                ->whereNull('landing_visit_id')
                ->limit(1)
                ->update([
                    'landing_visit_id' => $visitId,
                    'joined_at' => $now,
                    'updated_at' => $now,
                ]);

            return;
        }

        foreach (['gclid', 'gbraid', 'wbraid'] as $type) {
            $id = trim((string) ($data[$type] ?? ''));
            if ($id === '') {
                continue;
            }

            $candidates = ClickTrackerEvent::query()
                ->where('click_id', $id)
                ->where(function ($q) use ($type): void {
                    $q->where('click_id_type', $type)->orWhereNull('click_id_type');
                })
                ->where('domain_id', $domainId)
                ->whereNull('landing_visit_id')
                ->orderBy('id')
                ->limit(2)
                ->get(['id']);

            if ($candidates->count() !== 1) {
                continue;
            }

            ClickTrackerEvent::query()
                ->where('id', $candidates->first()->id)
                ->where('domain_id', $domainId)
                ->whereNull('landing_visit_id')
                ->update([
                    'landing_visit_id' => $visitId,
                    'joined_at' => $now,
                    'updated_at' => $now,
                ]);

            return;
        }
    }
}
