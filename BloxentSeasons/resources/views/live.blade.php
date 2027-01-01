{{-- What is on today. The greeting and the switch are put into the page before it is painted for the first time. --}}
@use('Paymenter\Extensions\Others\BloxentSeasons\BloxentSeasons')
@include('bxseasons::kit')
<script type="application/json" id="bxseasons">{!! json_encode($live, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<template id="bxseasons-parts">
    @if ($greeting) <p class="bxs-greeting page-width container"><bdi lang="{{ $greeting['lang'] }}">{{ $greeting['text'] }}</bdi></p> @endif
    <p class="bxs-switch"><button type="button" data-season-switch><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg><span class="bxs-off">{{ __('bxseasons::t.off') }}</span><span class="bxs-on">{{ __('bxseasons::t.on') }}</span></button></p>
</template>
<style>
.bxs-greeting { padding-top: 1rem; font-size: 1.0625rem; font-weight: 600; line-height: 1.45; text-align: start; overflow-wrap: anywhere; }
.bxs-switch { display: flex; justify-content: center; padding: .5rem 1rem; } .bxs-switch button { display: inline-flex; align-items: center; gap: .5rem; min-height: 2.5rem; padding-inline: .75rem; font-size: .8125rem; opacity: .8; cursor: pointer; border-radius: .5rem; } .bxs-switch button:hover { opacity: 1; } .bxs-switch button:focus-visible { outline: 2px solid currentColor; outline-offset: 2px; }
.bxs-on, [data-season-off] .bxs-off { display: none; } [data-season-off] .bxs-on { display: inline; } [data-season-off] .bxs-greeting { display: none; }
</style>
<script>(function () { var parts = document.getElementById('bxseasons-parts'); if (!parts || document.querySelector('.bxs-switch')) return; try { document.documentElement.toggleAttribute('data-season-off', {!! $live['off'] === null ? "localStorage.getItem('bxseasons.off') === '1'" : ($live['off'] ? 'true' : 'false') !!}); } catch (e) {} var copy = parts.content.cloneNode(true), main = document.querySelector('main'), foot = document.querySelector('.roost-foot'), line = copy.querySelector('.bxs-greeting'), key = copy.querySelector('.bxs-switch'); if (line && main) main.prepend(line); foot ? foot.prepend(key) : (main || document.body).append(key); })()</script>
<script type="module" src="{{ BloxentSeasons::file() }}" data-navigate-once></script>
