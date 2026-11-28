{{-- Fill in → Review → Confirmed indicator. $current: 2 (review) or 3 (confirmed). --}}
@php $stepNames = [1 => 'Fill in', 2 => 'Review', 3 => 'Confirmed']; @endphp
<nav class="adx-steps adx-noprint" aria-label="Application steps">
    @foreach($stepNames as $number => $name)
        @if($number > 1)<span class="adx-steps__sep" aria-hidden="true">—</span>@endif
        <span class="{{ $number < $current ? 'adx-steps__done' : ($number === $current ? 'adx-steps__now' : 'adx-steps__later') }}" @if($number === $current) aria-current="step" @endif>{{ $number }} · {{ $name }}</span>
    @endforeach
</nav>
<div class="adx-noprint">
    <div class="adx-bars" aria-hidden="true">@foreach($stepNames as $number => $name)<span class="{{ $number <= $current ? 'is-on' : '' }}"></span>@endforeach</div>
</div>
