<?php

namespace Paymenter\Extensions\Others\BloxentSeasons\Admin\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Livewire\Attributes\Url;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Feasts;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Plans;
use Paymenter\Extensions\Others\BloxentSeasons\Core\Year;
use Paymenter\Extensions\Others\BloxentSeasons\Refused;
use Paymenter\Extensions\Others\BloxentSeasons\Seasons as Kept;
use Paymenter\Extensions\Others\BloxentSeasons\Tidy;

/** The year of the shop: every celebration with its days and its look, and a small shop beside it that wears what is chosen. */
class Seasons extends Page
{
    public const array TABS = ['year' => 'The year', 'now' => 'Right now', 'where' => 'Where', 'panel' => 'Panel'];

    public const array GROUPS = ['soon' => 'Coming up', 'on' => 'Switched on', 'everybody' => 'Everywhere', 'islam' => 'Islamic', 'christian' => 'Christian', 'world' => 'Around the world', 'seasons' => 'Seasons', 'own' => 'Your own'];

    public const array NAMES = ['birthday' => 'Birthday of the shop', 'newyear' => 'New Year', 'fitr' => 'Eid al-Fitr', 'adha' => 'Eid al-Adha', 'ramadan' => 'Ramadan', 'halloween' => 'Halloween', 'winter' => 'Winter', 'spring' => 'Spring', 'summer' => 'Summer', 'autumn' => 'Autumn', 'national' => 'National day', 'hijri' => 'Islamic New Year', 'mawlid' => 'Mawlid', 'nicholas' => 'Saint Nicholas', 'epiphany' => 'Epiphany', 'christmas' => 'Christmas', 'orthodoxchristmas' => 'Orthodox Christmas', 'advent' => 'Advent', 'easter' => 'Easter', 'orthodoxeaster' => 'Orthodox Easter', 'carnival' => 'Carnival', 'valentine' => 'Valentine’s Day', 'mother' => 'Mother’s Day', 'father' => 'Father’s Day', 'patrick' => 'Saint Patrick’s Day', 'thanksgiving' => 'Thanksgiving', 'dead' => 'Day of the Dead', 'oktoberfest' => 'Oktoberfest', 'lunar' => 'Lunar New Year', 'midautumn' => 'Mid-Autumn Festival', 'diwali' => 'Diwali', 'holi' => 'Holi', 'nowruz' => 'Nowruz', 'hanukkah' => 'Hanukkah'];

    public const array EFFECTS = ['own' => 'Made for this day', 'snow' => 'Snow', 'leaves' => 'Autumn leaves', 'blossom' => 'Blossom', 'rain' => 'Rain on glass', 'fireflies' => 'Fireflies', 'lanterns' => 'Paper lanterns', 'fanous' => 'Ramadan lanterns', 'confetti' => 'Confetti', 'fireworks' => 'Fireworks', 'none' => 'Nothing'];

    public const array TOPS = ['own' => 'Made for this day', 'lights' => 'Lights', 'colours' => 'Coloured lights', 'garland' => 'Garland', 'pennants' => 'Pennants', 'none' => 'Nothing'];

    public const array MUCH = [1 => 'Quiet', 2 => 'Medium', 3 => 'Lively'];

    public const array TONGUES = ['en' => 'English', 'ar' => 'Arabic', 'de' => 'German', 'fr' => 'French', 'es' => 'Spanish', 'ru' => 'Russian', 'zh-Hans' => 'Chinese'];

    public const array WHERE = ['enter' => ['Signing in and registering', ''], 'shop' => ['The shop itself', 'The first page, categories and products.'], 'inside' => ['Pages of a customer', 'Services, tickets and the account.'], 'pay' => ['Cart, bills and paying', 'People decide about money here, so it is off at first.']];

    protected string $view = 'bxseasons::year';

    protected static string|\BackedEnum|null $navigationIcon = 'ri-snowflake-line';

    protected static ?string $title = 'Seasons';

    protected static ?string $slug = 'bloxent-seasons';

    protected static ?int $navigationSort = 60;

    protected Width|string|null $maxContentWidth = Width::Full;

    #[Url]
    public string $tab = 'year';

    #[Url]
    public string $group = 'soon';

    public string $find = '';

    /** The plan that is open, "new" for one that is not kept yet, or nothing. */
    public string $open = '';

    /** What is being changed: name, place, from, to, move and look. */
    public array $form = [];

    public string $tongue = 'en';

    public bool $changed = false;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('admin.bxseasons.change');
    }

    public function mount(): void
    {
        isset(self::TABS[$this->tab]) || $this->tab = 'year';
        isset(self::GROUPS[$this->group]) || $this->group = 'soon';
        $this->tab === 'now' && $this->now();
    }

    public function show(string $tab): void
    {
        $this->tab = isset(self::TABS[$tab]) ? $tab : 'year';
        $this->close();
        $this->tab === 'now' && $this->now();
    }

    public function among(string $group): void
    {
        $this->group = isset(self::GROUPS[$group]) ? $group : 'soon';
        $this->find = '';
        $this->close();
    }

    public function close(): void
    {
        [$this->open, $this->form, $this->changed] = ['', [], false];
        $this->resetErrorBag();
    }

    private function today(): string
    {
        return Year::today(Kept::zone());
    }

    /** The plan for a time the owner chooses by hand, above all others. */
    private function now(): void
    {
        $now = Kept::all()['now'];
        [$this->open, $this->form, $this->changed] = ['now', ['until' => $now['until'] !== null && $now['until'] >= $this->today() ? $now['until'] : Year::move($this->today(), 7), 'look' => $now['look']], false];
    }

    public function edit(string $id): void
    {
        $plan = Kept::plan($id);
        if (! $plan || $this->open === $id) {
            $this->close();

            return;
        }
        $this->close();
        $time = Tidy::next($plan, Kept::all()['half'], $this->today());
        $days = isset($plan['from'], $plan['to']) ? [$plan['from'], $plan['to']] : Year::usual($plan['kind'], Kept::all()['half'], $plan['place'] ?? null) ?? ['', ''];
        $this->open = $id;
        $this->form = ['name' => (string) $plan['name'], 'place' => (string) ($plan['place'] ?? ''), 'from' => $days[0], 'to' => $days[1], 'move' => isset($time['year'], $plan['shift']) && $plan['shift']['year'] === $time['year'] ? $plan['shift']['days'] : 0, 'look' => $plan['look']];
    }

    public function add(): void
    {
        $this->close();
        $this->group = 'own';
        $day = substr($this->today(), 5);
        [$this->open, $this->changed] = ['new', true];
        $this->form = ['name' => '', 'place' => '', 'from' => $day, 'to' => $day, 'move' => 0, 'look' => Tidy::look(['effect' => 'confetti', 'strength' => 1], 'own')];
    }

    public function updated(string $key): void
    {
        if (str_starts_with($key, 'form')) {
            $this->changed = true;
            $this->resetErrorBag();
        }
    }

    /** What is chosen, as one plan. Whatever the browser has sent: only what we know stays. */
    public function plan(): array
    {
        $kept = $this->open === 'new' ? ['kind' => 'own'] : (Kept::plan($this->open) ?? ['kind' => 'own']);
        $days = Tidy::days($kept['kind'], ['from' => $this->form['from'] ?? null, 'to' => $this->form['to'] ?? null, 'place' => $this->form['place'] ?? null] + $kept);

        return $days + ['kind' => $kept['kind'], 'name' => $kept['kind'] === 'own' ? Tidy::line($this->form['name'] ?? '', 60) : null, 'look' => Tidy::look($this->form['look'] ?? [], $this->open === 'now' ? null : $kept['kind'])];
    }

    public function save(): void
    {
        if ($this->open === '' || $this->open === 'now') {
            return;
        }
        $plan = $this->plan();
        if ($plan['kind'] === 'own' && $plan['name'] === '') {
            $this->addError('name', 'Give it a name.');

            return;
        }
        if ($plan['from'] === null && ! in_array($plan['kind'], Feasts::MOVING, true) && ($plan['kind'] === 'own' || $plan['kind'] === 'birthday')) {
            $this->addError('days', 'Choose a day.');

            return;
        }
        foreach (['from', 'to'] as $end) {
            if (($this->form[$end] ?? '') !== '' && ! in_array($plan['kind'], [...Feasts::MOVING, 'national'], true) && Tidy::day($this->form[$end]) === null) {
                $this->addError('days', 'There is no such day.');

                return;
            }
        }
        // The usual days stay the usual ones, so that the other half of the earth still moves them.
        if ($plan['from'] !== null && [$plan['from'], $plan['to']] === Year::usual($plan['kind'], Kept::all()['half'], $plan['place'])) {
            $plan['from'] = $plan['to'] = null;
        }
        $time = in_array($plan['kind'], Feasts::MOVING, true) ? Tidy::next(['shift' => null] + $plan, Kept::all()['half'], $this->today()) : null;
        $move = max(-2, min(2, (int) ($this->form['move'] ?? 0)));
        $plan['shift'] = $time && $move !== 0 ? ['year' => $time['year'], 'days' => $move] : null;
        try {
            $this->open === 'new' ? Kept::add($plan) : Kept::change($this->open, $plan);
        } catch (Refused $no) {
            $this->addError('name', $no->getMessage());

            return;
        }
        $this->close();
        $this->said();
    }

    private function said(string $text = 'Saved. People see it when they next open a page.'): void
    {
        Notification::make()->title($text)->success()->send();
    }

    public function flip(string $id): void
    {
        $plan = Kept::plan($id);
        if (! $plan) {
            return;
        }
        // A day nobody has told us cannot come.
        if (! $plan['on'] && Tidy::next($plan, Kept::all()['half'], $this->today()) === null) {
            $this->open === $id || $this->edit($id);
            $this->addError($plan['kind'] === 'national' ? 'place' : 'days', $plan['kind'] === 'national' ? 'Choose the country first.' : 'Choose the day first.');

            return;
        }
        Kept::change($id, ['on' => ! $plan['on']]);
    }

    public function raise(string $id, int $by): void
    {
        Kept::move($id, $by > 0 ? 1 : -1);
    }

    public function drop(string $id): void
    {
        Kept::remove($id);
        $this->close();
    }

    public function start(): void
    {
        $until = Tidy::date($this->form['until'] ?? null);
        if ($until === null || $until < $this->today() || $until > Year::move($this->today(), 366)) {
            $this->addError('until', 'Choose a day from today on, within a year.');

            return;
        }
        Kept::keep(['now' => ['on' => true, 'until' => $until, 'look' => Tidy::look($this->form['look'] ?? [], null)]] + Kept::all());
        $this->now();
        $this->said();
    }

    public function stop(): void
    {
        $all = Kept::all();
        $all['now']['on'] = false;
        Kept::keep($all);
        $this->now();
    }

    public function seen(string $where): void
    {
        $all = Kept::all();
        if (isset(Kept::WHERE[$where])) {
            $all['where'][$where] = ! $all['where'][$where];
            Kept::keep($all);
        }
    }

    public function half(string $half): void
    {
        Kept::keep(['half' => $half === 'south' ? 'south' : 'north'] + Kept::all());
    }

    public function fetch(): void
    {
        try {
            Kept::fetch();
            $this->said('The shop now has the plans of your panel.');
        } catch (Refused $no) {
            Notification::make()->title($no->getMessage())->danger()->send();
        }
    }

    public static function called(array $plan): string
    {
        return $plan['kind'] === 'own' ? (string) ($plan['name'] ?: 'My plan') : self::NAMES[$plan['kind']];
    }

    public static function country(string $code): string
    {
        return class_exists(\Locale::class) ? (\Locale::getDisplayRegion("-$code", 'en') ?: $code) : $code;
    }

    public static function day(string $day, bool $year = false): string
    {
        return date($year ? 'j F Y' : 'j M', (int) strtotime("$day 12:00:00 UTC"));
    }

    /** @return list<array{plan: array<string, mixed>, time: ?array<string, mixed>, at: int}> */
    private function rows(): array
    {
        $all = Kept::all();
        $today = $this->today();
        $find = mb_strtolower(Tidy::line($this->find, 60));
        $rows = [];
        foreach ($all['plans'] as $at => $plan) {
            $hit = $find !== '' ? str_contains(mb_strtolower(self::called($plan).' '.implode(' ', array_map(self::country(...), array_keys(Feasts::places($plan['kind']))))), $find)
                : match ($this->group) { 'soon' => $plan['kind'] !== 'national' && $plan['kind'] !== 'birthday' || $plan['on'], 'on' => $plan['on'], 'own' => $plan['kind'] === 'own', default => in_array($plan['kind'], Feasts::GROUPS[$this->group], true) };
            $hit && $rows[] = ['plan' => $plan, 'time' => Tidy::next($plan, $all['half'], $today), 'at' => $at];
        }
        if ($find === '' && $this->group === 'soon') {
            $rows = array_values(array_filter($rows, fn (array $one): bool => $one['time'] !== null && ! in_array($one['plan']['kind'], Feasts::GROUPS['seasons'], true)));
            usort($rows, fn (array $a, array $b): int => $a['time']['from'] <=> $b['time']['from']);
            $rows = array_slice($rows, 0, 10);
        }

        return $rows;
    }

    protected function getViewData(): array
    {
        $all = Kept::all();
        $now = Kept::now();
        $plan = $this->open !== '' ? $this->plan() : ($now ? ['kind' => $now['look']['style'] ?? 'own', 'look' => $now['look']] : null);
        $look = $plan ? ($this->open === '' ? $now['look'] : Feasts::drawn($plan)) : null;
        $name = fn (string $id): string => $id === 'now' ? 'What you started by hand' : self::called(Kept::plan($id) ?? ['kind' => 'own', 'name' => '']);

        return ['all' => $all, 'rows' => $this->rows(), 'now' => $now, 'today' => $this->today(), 'chosen' => $plan, 'look' => $look, 'name' => $name, 'zone' => Kept::zone(), 'joined' => Kept::joined(),
            'year' => Kept::coming(365), 'count' => count(array_filter($all['plans'], fn (array $one): bool => $one['on']))];
    }
}
