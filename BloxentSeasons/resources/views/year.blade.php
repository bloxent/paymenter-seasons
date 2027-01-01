@use('Paymenter\Extensions\Others\BloxentSeasons\Admin\Pages\Seasons')
@use('Paymenter\Extensions\Others\BloxentSeasons\BloxentSeasons')
@use('Paymenter\Extensions\Others\BloxentSeasons\Core\Feasts')
@php
    $pick = fn (string $model, string $label, array $all): string => '<label class="bxs-field"><span>'.e($label).'</span><select class="bxs-in" wire:model.live="'.$model.'">'.implode('', array_map(fn ($k, $v) => '<option value="'.e((string) $k).'">'.e($v).'</option>', array_keys($all), $all)).'</select></label>';
    $tick = fn (string $model, string $label, string $help = ''): string => '<label class="bxs-tick"><input type="checkbox" wire:model.live="'.$model.'"><span>'.e($label).($help ? '<small>'.e($help).'</small>' : '').'</span></label>';
    $kind = $chosen['kind'] ?? null; $own = $kind !== null && $open !== 'now' && (Feasts::READY[$kind][0] ?? '') === 'own';
    $effects = array_filter(Seasons::EFFECTS, fn (string $one): bool => $one !== 'own' || $own, ARRAY_FILTER_USE_KEY); $tops = array_filter(Seasons::TOPS, fn (string $one): bool => $one !== 'own' || ($open !== 'now' && in_array($kind, Feasts::LINES, true)), ARRAY_FILTER_USE_KEY);
    $span = fn (array $time): string => $time['from'] === $time['to'] ? Seasons::day($time['from']) : Seasons::day($time['from']).' to '.Seasons::day($time['to']);
@endphp
<x-filament-panels::page>
<style>
.bxs { --ink: var(--gray-950); --soft: var(--gray-600); --box: #fff; --line: var(--gray-200); --low: var(--gray-100); --go: var(--primary-600); display: grid; gap: 1rem; color: var(--ink); min-width: 0; } .dark .bxs { --ink: #fff; --soft: var(--gray-400); --box: var(--gray-900); --line: var(--gray-800); --low: var(--gray-800); --go: var(--primary-400); }
.bxs-bar { display: flex; flex-wrap: wrap; gap: .4rem; align-items: center; } .bxs-tabs { display: flex; gap: 1.25rem; border-bottom: 1px solid var(--line); overflow-x: auto; } .bxs-tab { padding: .6rem .1rem; font-size: .9375rem; font-weight: 600; color: var(--soft); white-space: nowrap; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -1px; } .bxs-tab:hover { color: var(--ink); } .bxs-tab[aria-selected=true] { color: var(--ink); border-color: var(--go); }
.bxs-key { padding: .45rem .8rem; border-radius: .5rem; font-size: .875rem; font-weight: 600; border: 1px solid var(--line); background: var(--box); color: var(--ink); cursor: pointer; } .bxs-key:hover { background: var(--low); } .bxs-key[aria-pressed=true] { border-color: var(--go); box-shadow: inset 0 0 0 1px var(--go); } .bxs-key:disabled { opacity: .45; cursor: default; } .bxs-main { background: var(--go); border-color: var(--go); color: #fff; } .dark .bxs-main { color: var(--gray-950); } .bxs-main:hover { background: var(--go); filter: brightness(1.08); } .bxs :is(button, select, input):focus-visible { outline: 2px solid var(--go); outline-offset: 2px; }
.bxs-two { display: grid; gap: 1rem; align-items: start; min-width: 0; } .bxs-two > * { min-width: 0; } @media (min-width: 64rem) { .bxs-two { grid-template-columns: minmax(0, 1fr) 24rem; } .bxs-side { position: sticky; top: 5rem; } } .bxs-side { display: grid; gap: 1rem; } @media (max-width: 63.99rem) { .bxs-side { display: contents; } .bxs-side > * { order: 1; } .bxs-side > bx-season, .bxs-side > .bxs-state { order: -1; } }
.bxs-box { background: var(--box); border: 1px solid var(--line); border-radius: .75rem; padding: 1.1rem; min-width: 0; } .bxs-box h2 { font-weight: 600; font-size: 1rem; } .bxs-soft, .bxs small { color: var(--soft); font-size: .8125rem; line-height: 1.45; } .bxs small { display: block; } .bxs-bad { color: var(--danger-600); font-size: .8125rem; font-weight: 600; } .dark .bxs-bad { color: var(--danger-400); }
.bxs-form { display: grid; gap: .9rem; margin-top: .9rem; } .bxs-pair { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr)); } .bxs-field { display: grid; gap: .3rem; font-size: .8125rem; color: var(--soft); align-content: start; } .bxs-in { width: 100%; border-radius: .5rem; border: 1px solid var(--line); background: var(--low); color: var(--ink); padding: .5rem .7rem; font-size: .875rem; color-scheme: light; } .dark .bxs-in { color-scheme: dark; } .bxs-tick { display: flex; gap: .6rem; align-items: flex-start; font-size: .875rem; cursor: pointer; } .bxs-tick input { margin-top: .15rem; border-radius: .25rem; accent-color: var(--go); }
.bxs-rows { display: grid; } .bxs-row { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: .5rem 1rem; align-items: center; padding: .7rem 0; border-top: 1px solid var(--line); } .bxs-rows > li:first-child .bxs-row { border-top: 0; } .bxs-name { text-align: start; cursor: pointer; display: grid; gap: .1rem; min-width: 0; overflow-wrap: anywhere; } .bxs-name b { font-weight: 600; } .bxs-name:hover b { text-decoration: underline; text-underline-offset: 3px; } .bxs-state { display: inline-flex; align-items: center; gap: .45rem; } .bxs-state::before { content: ''; width: .5rem; height: .5rem; border-radius: 50%; background: var(--gray-400); flex: none; } .bxs-state.is-on::before { background: var(--success-500); }
.bxs-switch-key { position: relative; width: 2.5rem; height: 1.5rem; border-radius: .75rem; background: var(--gray-400); cursor: pointer; transition: background .15s; flex: none; } .dark .bxs-switch-key { background: var(--gray-600); } .bxs-switch-key::after { content: ''; position: absolute; top: .1875rem; inset-inline-start: .1875rem; width: 1.125rem; height: 1.125rem; border-radius: 50%; background: #fff; transition: transform .15s; } .bxs-switch-key[aria-checked=true] { background: var(--go); } .bxs-switch-key[aria-checked=true]::after { transform: translateX(1rem); } .bxs-open { border-top: 1px solid var(--line); padding: 1rem 0 1.25rem; }
.bxs .seasn-stage { position: relative; overflow: hidden; height: 20rem; border: 1px solid var(--line); border-radius: .75rem; background: var(--gray-50); color: var(--ink); } .dark .bxs .seasn-stage { background: var(--gray-950); } @media (max-width: 63.99rem) { .bxs .seasn-stage { height: 13rem; } } .seasn-mini-bar { display: flex; align-items: center; height: 2.75rem; padding: .625rem 1rem 0; font-size: .875rem; font-weight: 600; border-bottom: 1px solid var(--line); } .seasn-mini-page { padding: 1rem; } .seasn-greeting { font-size: .875rem; font-weight: 600; margin-bottom: .75rem; overflow-wrap: anywhere; } .seasn-mini-cards { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; } .seasn-mini-card { display: grid; align-content: center; gap: .5rem; height: 4rem; padding-inline: .75rem; border-radius: .5rem; background-color: var(--box); } .seasn-mini-card i { height: .375rem; border-radius: 3px; background: var(--gray-400); opacity: .55; }
.bxs-year { display: grid; gap: .5rem; margin-top: .75rem; max-height: 18rem; overflow-y: auto; } .bxs-year li { display: flex; justify-content: space-between; gap: 1rem; font-size: .875rem; } .bxs-year span { color: var(--soft); white-space: nowrap; font-variant-numeric: tabular-nums; }
</style>
<div class="bxs">
    <div class="bxs-tabs" role="tablist">@foreach (Seasons::TABS as $key => $word)<button type="button" role="tab" class="bxs-tab" wire:key="t-{{ $key }}" wire:click="show('{{ $key }}')" aria-selected="{{ $tab === $key ? 'true' : 'false' }}">{{ $word }}</button>@endforeach</div>
    <div class="bxs-two">
        <div class="bxs-box">
            @if ($tab === 'year')
            <div class="bxs-bar" role="group" aria-label="Which ones">@foreach (Seasons::GROUPS as $key => $word)<button type="button" class="bxs-key" wire:key="g-{{ $key }}" wire:click="among('{{ $key }}')" aria-pressed="{{ $find === '' && $group === $key ? 'true' : 'false' }}">{{ $word }}@if ($key === 'on') ({{ $count }})@endif</button>@endforeach</div>
            <div class="bxs-bar" style="margin: .75rem 0; flex-wrap: nowrap"><input class="bxs-in" type="search" wire:model.live.debounce.300ms="find" placeholder="Search celebrations and countries" aria-label="Search celebrations and countries"><button type="button" class="bxs-key" style="white-space: nowrap" wire:click="add">Add your own</button></div>
            @if ($open === 'new') <div class="bxs-open" wire:key="new"><h2>Your own plan</h2>@include('bxseasons::form')</div> @endif
            <ul class="bxs-rows">
                @forelse ($rows as ['plan' => $plan, 'time' => $time])
                <li wire:key="p-{{ $plan['id'] }}">
                    <div class="bxs-row">
                        <button type="button" class="bxs-name" wire:click="edit('{{ $plan['id'] }}')" aria-expanded="{{ $open === $plan['id'] ? 'true' : 'false' }}"><b>{{ Seasons::called($plan) }}</b><span class="bxs-soft">@if ($time){{ $time['from'] <= $today ? 'On now, until '.Seasons::day($time['to']) : $span($time).', '.substr($time['from'], 0, 4) }}@else{{ $plan['kind'] === 'national' ? 'Choose the country' : 'Choose the day' }}@endif</span></button>
                        <div class="bxs-bar">
                            @if ($group === 'on' && $find === '')<button type="button" class="bxs-key" wire:click="raise('{{ $plan['id'] }}', -1)" @disabled($loop->first) aria-label="Move {{ Seasons::called($plan) }} up">Up</button><button type="button" class="bxs-key" wire:click="raise('{{ $plan['id'] }}', 1)" @disabled($loop->last) aria-label="Move {{ Seasons::called($plan) }} down">Down</button>@endif
                            <button type="button" role="switch" class="bxs-switch-key" wire:click="flip('{{ $plan['id'] }}')" aria-checked="{{ $plan['on'] ? 'true' : 'false' }}" aria-label="{{ Seasons::called($plan) }}"></button>
                        </div>
                    </div>
                    @if ($open === $plan['id']) <div class="bxs-open">@include('bxseasons::form')</div> @endif
                </li>
                @empty
                <li class="bxs-soft">{{ $find !== '' ? 'Nothing here is called that. Add a plan of your own for it.' : ($group === 'own' ? 'No plan of your own yet. Add one for a day only your customers know.' : 'Nothing is switched on yet.') }}</li>
                @endforelse
            </ul>
            @if ($group === 'on' && $find === '' && $count > 1) <p class="bxs-soft">When two meet, the upper one shows.</p> @endif
            @elseif ($tab === 'now')
            <h2>Right now</h2><p class="bxs-soft">Begins today, comes before every plan and ends by itself.</p>
            @include('bxseasons::form')
            @elseif ($tab === 'where')
            <h2>Where it is seen</h2>
            <ul class="bxs-rows">@foreach (Seasons::WHERE as $key => [$word, $help])<li wire:key="w-{{ $key }}"><div class="bxs-row"><div><b style="font-weight: 600">{{ $word }}</b><small>{{ $help }}</small></div><button type="button" role="switch" class="bxs-switch-key" wire:click="seen('{{ $key }}')" aria-checked="{{ $all['where'][$key] ? 'true' : 'false' }}" aria-label="{{ $word }}"></button></div></li>@endforeach</ul>
            <h2 style="margin-top: 1.25rem">Your half of the earth</h2><p class="bxs-soft" style="margin-bottom: .6rem">Winter, spring, summer and autumn move to the right months.</p>
            <div class="bxs-bar" role="group" aria-label="Your half of the earth"><button type="button" class="bxs-key" wire:click="half('north')" aria-pressed="{{ $all['half'] === 'north' ? 'true' : 'false' }}">Northern half</button><button type="button" class="bxs-key" wire:click="half('south')" aria-pressed="{{ $all['half'] === 'south' ? 'true' : 'false' }}">Southern half</button></div>
            <p class="bxs-soft" style="margin-top: 1.25rem">Everybody can switch the decoration off at the foot of the page. A device that asks for less motion gets a picture that stands still. Days begin at midnight in {{ $zone }}.</p>
            @else
            <h2>The same year in shop and panel</h2><p class="bxs-soft">Takes the plans, days, looks and greetings of Seasons in your panel. What the shop has now is replaced. Where it is seen stays as you chose it.</p>
            <div style="margin-top: 1rem">@if ($joined)<button type="button" class="bxs-key bxs-main" wire:click="fetch" wire:confirm="Replace the plans of the shop with those of the panel?" wire:loading.attr="disabled">Take the plans of the panel</button>@else<p class="bxs-state bxs-soft">No panel is joined. That is done by <a href="https://github.com/bloxent/paymenter-bridge" target="_blank" rel="noopener" style="text-decoration: underline">Bridge</a>.</p>@endif</div>
            @endif
        </div>
        <div class="bxs-side">
            <bx-season data-look="{{ json_encode(['effect' => $look['effect'] ?? 'none', 'strength' => $look['strength'] ?? 1, 'top' => $look['top'] ?? 'none', 'cards' => $look['cards'] ?? false, 'style' => $look['style'] ?? null, 'inks' => $look['inks'] ?? []]) }}" role="img" aria-label="A small shop that wears what is chosen">
                <div wire:ignore class="seasn-stage"><div class="seasn-mini-bar"><bdi>{{ config('app.name') }}</bdi></div><div class="seasn-mini-page"><p class="seasn-greeting" x-data="{ get line() { const g = $wire.form?.look?.greeting ?? {}; return g[$wire.tongue] || g.en || Object.values(g).find((one) => one) || '' } }" x-show="line" x-text="line"></p><div class="seasn-mini-cards"><div class="seasn-mini-card"><i style="width: 72%"></i><i style="width: 48%"></i></div><div class="seasn-mini-card"><i style="width: 54%"></i><i style="width: 30%"></i></div><div class="seasn-mini-card"><i style="width: 64%"></i><i style="width: 40%"></i></div><div class="seasn-mini-card"><i style="width: 60%"></i><i style="width: 36%"></i></div></div></div></div>
            </bx-season>
            <p class="bxs-state bxs-soft {{ $now ? 'is-on' : '' }}">{{ $now ? 'On today: '.$name($now['plan']).', until '.Seasons::day($now['last']) : 'Nothing is on today' }}</p>
            <div class="bxs-box"><h2>The year ahead</h2>@if ($year)<ul class="bxs-year">@foreach ($year as $one)<li><b style="font-weight: 600">{{ $name($one['plan']) }}</b><span>{{ $span(['from' => \Paymenter\Extensions\Others\BloxentSeasons\Core\Year::today($zone, $one['from']), 'to' => $one['last']]) }}</span></li>@endforeach</ul>@else<p class="bxs-soft">Switch on a celebration, and it stands here with its days.</p>@endif</div>
            <p class="bxs-soft" dir="ltr">By <a href="https://zrzur.com" target="_blank" rel="noopener" style="text-decoration: underline">zrzur.com</a></p>
        </div>
    </div>
</div>
<script type="module" src="{{ BloxentSeasons::file() }}" data-navigate-once></script>
</x-filament-panels::page>
