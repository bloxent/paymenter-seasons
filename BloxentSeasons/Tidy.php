<?php

namespace Paymenter\Extensions\Others\BloxentSeasons;

use Paymenter\Extensions\Others\BloxentSeasons\Core\Feasts;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Plans;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Year;

/** Takes what was typed or sent and leaves only what fits. Nothing else ever reaches the list. */
final class Tidy
{
    /** @return array<string, mixed>|null */
    public static function all(mixed $given): ?array
    {
        if (! is_array($given) || ! is_array($given['plans'] ?? null) || count($given['plans']) > 200) {
            return null;
        }
        $plans = $seen = [];
        foreach ($given['plans'] as $one) {
            $kind = is_array($one) ? ($one['kind'] ?? null) : null;
            if (! is_string($kind) || ($kind !== 'own' && ! isset(Feasts::READY[$kind])) || isset($seen[$id = $kind === 'own' ? 'own-'.substr(md5((string) json_encode($one['id'] ?? count($plans))), 0, 10) : $kind])) {
                continue;
            }
            $seen[$id] = true;
            $plans[] = ['id' => $id, 'kind' => $kind, 'name' => $kind === 'own' ? (self::line($one['name'] ?? '', 60) ?: 'My plan') : null, 'on' => ($one['on'] ?? false) === true] + self::days($kind, $one) + ['look' => self::look($one['look'] ?? [], $kind)];
        }
        $now = is_array($given['now'] ?? null) ? $given['now'] : [];

        return $plans === [] ? null : ['half' => ($given['half'] ?? '') === 'south' ? 'south' : 'north', 'now' => ['on' => ($now['on'] ?? false) === true, 'until' => self::date($now['until'] ?? null), 'look' => self::look($now['look'] ?? [], null)], 'plans' => $plans];
    }

    /** @return array{place: ?string, from: ?string, to: ?string, shift: ?array{year: int, days: int}} */
    public static function days(string $kind, array $one): array
    {
        $place = is_string($one['place'] ?? null) && isset(Feasts::places($kind)[$one['place']]) ? $one['place'] : null;
        $moves = in_array($kind, Feasts::MOVING, true);
        $from = $moves ? null : self::day($one['from'] ?? null);
        $to = $from === null ? null : self::day($one['to'] ?? null) ?? $from;
        $shift = is_array($one['shift'] ?? null) && is_numeric($one['shift']['year'] ?? null) ? ['year' => (int) $one['shift']['year'], 'days' => max(-2, min(2, (int) ($one['shift']['days'] ?? 0)))] : null;

        return ['place' => $place, 'from' => $from, 'to' => $to, 'shift' => $moves && $shift && $shift['days'] !== 0 ? $shift : null];
    }

    /** @return array<string, mixed> */
    public static function look(mixed $look, ?string $kind): array
    {
        $look = is_array($look) ? $look : [];
        $own = (Feasts::READY[$kind ?? ''][0] ?? '') === 'own';
        $effect = in_array($look['effect'] ?? null, Plans::EFFECTS, true) ? $look['effect'] : 'none';
        $top = in_array($look['top'] ?? null, Plans::TOPS, true) ? $look['top'] : 'none';
        $words = [];
        foreach (Plans::LANGUAGES as $one) {
            if (($line = self::line($look['greeting'][$one] ?? '', 160)) !== '') {
                $words[$one] = $line;
            }
        }

        // What was drawn for a celebration belongs to its own plan.
        return ['effect' => $effect === 'own' && ! $own ? 'none' : $effect, 'strength' => max(1, min(3, (int) ($look['strength'] ?? 1))), 'top' => $top === 'own' && ! in_array($kind, Feasts::LINES, true) ? 'none' : $top,
            'cards' => (bool) ($look['cards'] ?? false), 'evening' => (bool) ($look['evening'] ?? false), 'greeting' => $words];
    }

    public static function line(mixed $text, int $most): string
    {
        return is_string($text) ? mb_substr(trim((string) preg_replace('/[\p{C}\s]+/u', ' ', $text)), 0, $most) : '';
    }

    /** 12-24, or null. */
    public static function day(mixed $day): ?string
    {
        return is_string($day) && preg_match('/^(\d\d)-(\d\d)$/D', $day, $part) && checkdate((int) $part[1], (int) $part[2], 2028) ? $day : null;
    }

    /** 2027-12-24, or null. */
    public static function date(mixed $day): ?string
    {
        return is_string($day) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/D', $day, $part) && checkdate((int) $part[2], (int) $part[3], (int) $part[1]) ? $day : null;
    }

    /** The next time a plan is on, from today. @return array{from: string, to: string, year?: int}|null */
    public static function next(array $plan, string $half, string $today): ?array
    {
        return array_find(Year::times($plan, $half, (int) substr($today, 0, 4) - 1, (int) substr($today, 0, 4) + 2), fn (array $one): bool => $one['to'] >= $today);
    }
}
