<?php

namespace Paymenter\Extensions\Others\BloxentSeasons;

use App\Models\Extension;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Feasts;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Plans;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Year;

/** The plans of the shop: what is on today, for whom, and how the owner changes it. The days and looks come from Core, which is the same as in the panel. */
final class Seasons
{
    public const array WHERE = ['enter' => true, 'shop' => true, 'inside' => true, 'pay' => false];

    private const string SEEN = 'bxseasons:all';

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return once(function (): array {
            // Read at every page, so it is kept. A shop that was updated by hand has no table before its migrations ran.
            $kept = Cache::rememberForever(self::SEEN, fn (): array => [json_decode((string) rescue(fn () => DB::table('ext_bloxent_seasons')->where('key', 'all')->value('value'), '', report: false), true)])[0];

            return self::whole($kept);
        });
    }

    private static function whole(mixed $kept): array
    {
        $all = Plans::read(is_array($kept) && is_array($kept['plans'] ?? null) ? $kept : null);

        return ['where' => array_intersect_key((array) ($kept['where'] ?? []), self::WHERE) + self::WHERE] + $all;
    }

    /** @param array<string, mixed> $all */
    public static function keep(array $all): void
    {
        DB::table('ext_bloxent_seasons')->updateOrInsert(['key' => 'all'], ['value' => json_encode($all, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
        Cache::forget(self::SEEN);
        \Illuminate\Support\Once::flush();
    }

    public static function zone(): string
    {
        return (string) (config('settings.timezone') ?: config('app.timezone', 'UTC'));
    }

    /** @return list<array<string, mixed>> what is on from today on. Kept for the day: the moon is not worked out at every page. */
    public static function coming(int $days = 45): array
    {
        $all = self::all();
        $key = 'bxseasons:coming:'.hash('xxh128', json_encode([$all, self::zone(), $days, Year::today(self::zone())], JSON_THROW_ON_ERROR));

        return Cache::remember($key, 90000, fn (): array => Plans::coming($all, self::zone(), days: $days));
    }

    /** What is on right now, or null. */
    public static function now(): ?array
    {
        $now = time();

        return array_find(self::coming(), fn (array $one): bool => $one['from'] <= $now && $now < $one['to']);
    }

    /** Which kind of page this is: to get in, to look around, somebody's own, or about money. */
    public static function place(?string $route): string
    {
        $route = (string) $route;

        return match (true) {
            (bool) preg_match('/^(login|register|2fa|password\\.|verification\\.|bxguard\\.)/', $route) => 'enter',
            $route === 'cart' || (bool) preg_match('/checkout|^invoices|payment|upgrade|^bxcredit|^bxquotes/', $route) => 'pay',
            (bool) preg_match('/^(dashboard|services|tickets|account)/', $route) => 'inside',
            default => 'shop',
        };
    }

    /** What a page needs, or null when nothing is on or comes soon. */
    public static function live(?User $user, ?string $route): ?array
    {
        if (! self::all()['where'][self::place($route)]) {
            return null;
        }
        $now = time();
        // Only what is on or begins before the page would be closed. Nobody else learns what comes later.
        $coming = array_values(array_filter(self::coming(), fn (array $one): bool => $one['to'] > $now && $one['from'] < $now + 43200));

        return $coming === [] ? null : [
            'coming' => array_map(fn (array $one): array => ['from' => $one['from'], 'to' => $one['to'], 'look' => array_diff_key($one['look'], ['greeting' => 0])], $coming),
            'off' => $user ? self::off($user) : null, 'keep' => $user ? route('bxseasons.mine') : null, 'token' => csrf_token(),
        ];
    }

    /** One line above the first page, the page of a customer and signing in. @return array{text: string, lang: string}|null */
    public static function greeting(?string $route, string $language): ?array
    {
        $look = in_array($route, ['home', 'dashboard', 'login', 'register'], true) ? (self::now()['look'] ?? null) : null;

        return $look ? Plans::greeting((array) ($look['greeting'] ?? []), $language) : null;
    }

    public static function off(User $user): ?bool
    {
        $kept = DB::table('ext_bloxent_seasons_off')->where('user_id', $user->id)->value('off');

        return $kept === null ? null : (bool) $kept;
    }

    public static function choose(User $user, bool $off): void
    {
        DB::table('ext_bloxent_seasons_off')->updateOrInsert(['user_id' => $user->id], ['off' => $off]);
    }

    /** A plan by its name. */
    public static function plan(string $id): ?array
    {
        return array_find(self::all()['plans'], fn (array $one): bool => $one['id'] === $id);
    }

    public static function change(string $id, array $with): void
    {
        $all = self::all();
        foreach ($all['plans'] as $at => $plan) {
            if ($plan['id'] === $id) {
                $all['plans'][$at] = array_replace($plan, $with);
            }
        }
        self::keep($all);
    }

    /** A plan of the owner's own, above the ready ones. */
    public static function add(array $with): void
    {
        $all = self::all();
        if (count(array_filter($all['plans'], fn (array $one): bool => $one['kind'] === 'own')) >= Plans::MOST) {
            throw new Refused('There can be at most '.Plans::MOST.' plans of your own.');
        }
        array_unshift($all['plans'], ['id' => 'own-'.strtolower(\Illuminate\Support\Str::random(10)), 'kind' => 'own', 'place' => null, 'on' => true, 'shift' => null] + $with);
        self::keep($all);
    }

    public static function remove(string $id): void
    {
        $all = self::all();
        $all['plans'] = array_values(array_filter($all['plans'], fn (array $one): bool => $one['id'] !== $id || $one['kind'] !== 'own'));
        self::keep($all);
    }

    /** When two meet, the upper one shows. */
    public static function move(string $id, int $by): void
    {
        $all = self::all();
        $at = array_find_key($all['plans'], fn (array $one): bool => $one['id'] === $id);
        // Over those that are off as well, so that one press always changes who wins.
        $to = $at;
        do {
            $to = $to === null ? null : $to + $by;
        } while ($to !== null && isset($all['plans'][$to]) && ! $all['plans'][$to]['on']);
        if ($to === null || ! isset($all['plans'][$to])) {
            return;
        }
        $one = array_splice($all['plans'], $at, 1);
        array_splice($all['plans'], $to, 0, $one);
        self::keep($all);
    }

    /** Whether this shop is joined with a panel that can tell its plans. */
    public static function joined(): bool
    {
        return class_exists(\Paymenter\Extensions\Servers\BloxentBridge\Line::class) && Extension::where('extension', 'BloxentBridge')->where('enabled', true)->exists();
    }

    /** Takes the plans of the panel: days, looks and greetings. Where they are seen in the shop stays. */
    public static function fetch(): void
    {
        $lines = self::joined() ? \Paymenter\Extensions\Servers\BloxentBridge\Line::all() : [];
        if ($lines === []) {
            throw new Refused('No panel is joined with this shop. Put in the code of Bridge first.');
        }
        // With more than one panel: the first that has plans to tell.
        $heard = false;
        foreach ($lines as $line) {
            $said = rescue(fn () => $line->ask('seasons'), null, false);
            $heard = $heard || is_array($said);
            if (isset($said['seasons'])) {
                self::take($said['seasons']);

                return;
            }
        }
        throw new Refused($heard ? 'The panel sent nothing that can be used. Is Seasons switched on there?' : 'The panel did not answer. It needs our extensions Bridge 1.2.0 or newer and Seasons.');
    }

    public static function take(mixed $given): void
    {
        $clean = Tidy::all($given);
        if ($clean === null) {
            throw new Refused('The panel sent nothing that can be used. Is Seasons switched on there?');
        }
        self::keep($clean + ['where' => self::all()['where']]);
    }
}
