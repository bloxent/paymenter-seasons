{{-- The fields of one plan, or of what is on right now. --}}
@use('Paymenter\Extensions\Others\BloxentSeasons\Admin\Pages\Seasons')
@use('Paymenter\Extensions\Others\BloxentSeasons\Core\Feasts')
<form class="bxs-form" wire:submit="{{ $open === 'now' ? 'start' : 'save' }}">
    @if ($kind === 'own' && $open !== 'now') <label class="bxs-field"><span>Name</span><input class="bxs-in" maxlength="60" wire:model.blur="form.name" placeholder="Birthday of our server">@error('name')<span class="bxs-bad">{{ $message }}</span>@enderror</label> @endif
    @if ($open === 'now')
    <label class="bxs-field"><span>Last day</span><input class="bxs-in" type="date" min="{{ $today }}" wire:model.live="form.until">@error('until')<span class="bxs-bad">{{ $message }}</span>@enderror</label>
    @elseif ($countries = Feasts::places($kind))
    <label class="bxs-field"><span>Country</span><select class="bxs-in" wire:model.live="form.place"><option value="">{{ $kind === 'national' ? 'Choose a country' : 'The usual day' }}</option>@foreach (collect($countries)->keys()->mapWithKeys(fn ($one) => [$one => Seasons::country($one)])->sort() as $key => $word)<option value="{{ $key }}">{{ $word }}</option>@endforeach</select>@error('place')<span class="bxs-bad">{{ $message }}</span>@enderror</label>
    @endif
    @if ($open !== 'now' && in_array($kind, Feasts::MOVING, true))
    {!! $pick('form.move', 'The days of this year', [0 => 'As worked out', -2 => 'Two days earlier', -1 => 'One day earlier', 1 => 'One day later', 2 => 'Two days later']) !!}
    <p class="bxs-soft">{{ in_array($kind, Feasts::ISLAM, true) ? 'Worked out by the calendar of Mecca. Where the moon has to be seen first, the days may differ: move them here for this one time.' : 'Worked out for every year. Move it here if you celebrate on another day; for this one time only.' }}</p>
    @elseif ($open !== 'now' && $kind !== 'national')
    <div class="bxs-pair">@foreach (['from' => 'First day', 'to' => 'Last day'] as $key => $word)
        <div class="bxs-field" role="group" aria-label="{{ $word }}" wire:key="{{ $open }}-{{ $key }}"><span>{{ $word }}, every year</span><div style="display: grid; grid-template-columns: 5rem minmax(0, 1fr); gap: .4rem">
            @php([$month, $date] = array_pad(explode('-', (string) ($form[$key] ?? '')), 2, ''))
            <select class="bxs-in" aria-label="Day" x-on:change="$wire.set('form.{{ $key }}', ($wire.form.{{ $key }} || '01-').slice(0, 3) + $event.target.value)"><option value="" @selected($date === '') disabled></option>@foreach (range(1, 31) as $one)<option value="{{ sprintf('%02d', $one) }}" @selected((int) $date === $one)>{{ $one }}</option>@endforeach</select>
            <select class="bxs-in" aria-label="Month" x-on:change="$wire.set('form.{{ $key }}', $event.target.value + ($wire.form.{{ $key }} || '-01').slice(-3))"><option value="" @selected($month === '') disabled></option>@foreach (range(1, 12) as $one)<option value="{{ sprintf('%02d', $one) }}" @selected((int) $month === $one)>{{ date('F', mktime(12, 0, 0, $one, 1)) }}</option>@endforeach</select>
        </div></div>@endforeach</div>
    @error('days')<p class="bxs-bad">{{ $message }}</p>@enderror
    @endif
    <div class="bxs-pair">{!! $pick('form.look.effect', 'What moves', $effects).$pick('form.look.strength', 'How much', Seasons::MUCH).$pick('form.look.top', 'Along the top', $tops) !!}</div>
    {!! $tick('form.look.cards', 'Snow on the boxes', 'A little snow lies on their upper edge.').$tick('form.look.evening', 'Only in the evening', 'It moves from 6 in the evening to 6 in the morning, by the clock of whoever looks.') !!}
    <div class="bxs-pair" style="grid-template-columns: minmax(0, 1fr) 9rem"><label class="bxs-field"><span>Greeting above the first page</span><input class="bxs-in" maxlength="160" dir="{{ $tongue === 'ar' ? 'rtl' : 'ltr' }}" wire:key="greeting-{{ $tongue }}" wire:model.live.debounce.400ms="form.look.greeting.{{ $tongue }}"></label>{!! $pick('tongue', 'Language', Seasons::TONGUES) !!}</div>
    <div class="bxs-bar">
        <button type="submit" class="bxs-key bxs-main">{{ $open === 'now' ? ($all['now']['on'] && $all['now']['until'] >= $today ? 'Save' : 'Start') : 'Save' }}</button>
        @if ($open === 'now') @if ($all['now']['on'] && $all['now']['until'] >= $today)<button type="button" class="bxs-key" wire:click="stop">Stop</button>@endif
        @else <button type="button" class="bxs-key" wire:click="close">Cancel</button>@if ($kind === 'own' && $open !== 'new')<button type="button" class="bxs-key" wire:click="drop('{{ $open }}')" wire:confirm="Delete this plan?">Delete</button>@endif @endif
    </div>
</form>
