{{-- Active / inactive tabs. Needs $status and $tabCounts. Keeps the other filters in the query string. --}}
<nav class="ds-tabs" aria-label="{{ __('Status') }}">
    @foreach(['all' => __('All'), 'active' => __('Active'), 'inactive' => __('Inactive')] as $key => $label)
        <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
           class="ds-tab {{ $status === $key ? 'is-active' : '' }}" @if($status === $key) aria-current="page" @endif>
            {{ $label }} <span class="ds-tab__count">{{ number_format($tabCounts[$key]) }}</span>
        </a>
    @endforeach
</nav>
