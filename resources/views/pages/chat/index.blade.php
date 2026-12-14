@extends('layouts.master')

@section('contents')
@php
    $currentUser = auth()->user();
    $activeConversationName = $activeConversation ? $activeConversation->titleFor($currentUser) : __('Communications');
    $activeConversationSubtitle = $activeConversation ? $activeConversation->subtitleFor($currentUser) : __('Select a conversation to begin.');
    $lastMessageDay = null;
    $totalUnreadCount = $conversations->sum('unread_count');
    $reactionOptions = [
        'like' => ['emoji' => '👍', 'label' => __('Like')],
        'love' => ['emoji' => '❤️', 'label' => __('Love')],
        'haha' => ['emoji' => '😂', 'label' => __('Haha')],
        'wow' => ['emoji' => '😮', 'label' => __('Wow')],
        'sad' => ['emoji' => '😢', 'label' => __('Sad')],
        'angry' => ['emoji' => '😡', 'label' => __('Angry')],
    ];
@endphp

<div
    class="container-fluid py-3 communications-page"
    data-chat-page-root
    data-current-user-id="{{ $currentUser->id }}"
    data-active-conversation-id="{{ $activeConversation?->id ?? '' }}"
    data-active-conversation="{{ $activePayload ? json_encode($activePayload) : '' }}"
    data-chat-limit="{{ $chatLimit }}"
    data-message-route-base="{{ url('/communications/conversations') }}"
    data-conversation-create-url="{{ route('communications.conversations.store') }}"
>
    <div class="communications-mobile-backdrop" data-chat-mobile-backdrop></div>
    <style>
        /* Chat layout. Colours come from the --c-* tokens so light and dark both work.
           The class names are also used by the chat script in resources/js/app.js. */
        .communications-page { position: relative; }
        .communications-mobile-backdrop { display: none; }

        .communications-grid { display: grid; grid-template-columns: minmax(260px, 320px) minmax(0, 1fr); gap: var(--sp-3); height: calc(100dvh - 200px); min-height: 520px; }
        .communications-panel { display: flex; flex-direction: column; min-width: 0; min-height: 0; overflow: hidden; border: 1px solid var(--c-border); border-radius: var(--r-lg); background: var(--c-surface); color: var(--c-text); }
        .communications-panel__header { display: flex; align-items: center; justify-content: space-between; gap: var(--sp-2); min-height: 52px; padding: var(--sp-2) var(--sp-3); border-bottom: 1px solid var(--c-border); }
        .communications-panel__title { margin: 0; font-size: var(--fs-md); font-weight: var(--fw-semibold); color: var(--c-text); }
        .communications-panel__actions { display: flex; align-items: center; gap: var(--sp-2); }
        .communications-panel__count { font-size: var(--fs-xs); color: var(--c-text-muted); }

        /* Search box and its people suggestions */
        .communications-search { position: relative; padding: var(--sp-2) var(--sp-3); }
        .communications-search__wrap { display: flex; align-items: center; gap: var(--sp-2); height: 38px; margin: 0; padding: 0 var(--sp-3); border: 1px solid var(--c-border); border-radius: var(--r-md); background: var(--c-surface-muted); color: var(--c-text-muted); }
        .communications-search__wrap:focus-within { border-color: var(--c-primary); }
        .communications-page .communications-search__input { flex: 1; width: 100%; min-width: 0; height: auto; padding: 0; border: 0 !important; border-radius: 0; background: transparent !important; box-shadow: none !important; outline: 0; font-size: var(--fs-sm); color: var(--c-text); }
        .communications-search__results { position: absolute; top: 100%; left: var(--sp-3); right: var(--sp-3); z-index: 25; max-height: 320px; overflow: auto; border: 1px solid var(--c-border); border-radius: var(--r-md); background: var(--c-surface); box-shadow: 0 16px 36px rgba(15, 23, 42, .25); }
        .communications-search__result { display: flex; align-items: center; justify-content: space-between; gap: var(--sp-2); width: 100%; padding: var(--sp-2) var(--sp-3); border: 0; border-bottom: 1px solid var(--c-border); background: transparent; color: var(--c-text); text-align: left; }
        .communications-search__result:last-child { border-bottom: 0; }
        .communications-search__result:hover, .communications-search__result:focus-visible { background: var(--c-surface-muted); outline: none; }
        .communications-search__result-main { display: flex; align-items: center; gap: var(--sp-2); flex: 1 1 auto; min-width: 0; }
        .communications-search__result-copy { flex: 1 1 auto; min-width: 0; }
        .communications-search__result-name { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--fs-sm); font-weight: var(--fw-semibold); color: var(--c-text); }
        .communications-search__result-meta { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--fs-xs); color: var(--c-text-muted); }
        .communications-search__result-action { flex: 0 0 auto; padding: 4px var(--sp-2); border: 0; border-radius: var(--r-sm); background: var(--c-primary-soft); color: var(--c-primary); font-size: var(--fs-xs); font-weight: var(--fw-semibold); }
        .communications-search__empty { padding: var(--sp-3); font-size: var(--fs-sm); color: var(--c-text-muted); }

        .communications-search__result-avatar, .conversation-card__avatar, .chat-thread-shell__avatar, .chat-thread-avatar { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; background: var(--c-primary-soft); color: var(--c-primary); font-size: var(--fs-xs); font-weight: var(--fw-bold); }

        /* Chat list: name and time on the first line, last message below */
        .conversation-list { flex: 1 1 auto; min-height: 0; overflow: auto; padding: 0 var(--sp-2) var(--sp-2); }
        .conversation-card { display: flex; align-items: center; gap: var(--sp-2); width: 100%; margin-bottom: 2px; padding: var(--sp-2); border: 1px solid transparent; border-radius: var(--r-md); color: var(--c-text); }
        .conversation-card:hover { background: var(--c-surface-muted); color: var(--c-text); text-decoration: none; }
        .conversation-card.is-active { border-color: var(--c-primary); background: var(--c-primary-soft); }
        .conversation-card.is-active .conversation-card__avatar { background: var(--c-primary); color: var(--c-on-primary); }
        .conversation-card__copy { position: relative; display: block; flex: 1 1 auto; min-width: 0; }
        .conversation-card__top { display: flex; align-items: center; gap: var(--sp-2); min-width: 0; padding-right: 76px; font-size: var(--fs-sm); font-weight: var(--fw-semibold); color: var(--c-text); }
        .conversation-card__preview { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--fs-xs); color: var(--c-text-muted); }
        .conversation-card__meta { position: absolute; top: 1px; right: 0; font-size: 11px; color: var(--c-text-muted); white-space: nowrap; }
        .conversation-card__meta > span:first-child { display: none; }
        .conversation-card--unread .conversation-card__preview { color: var(--c-text); font-weight: var(--fw-semibold); }
        .conversation-card__count { display: inline-flex; flex: 0 0 auto; align-items: center; justify-content: center; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; background: var(--c-primary); color: var(--c-on-primary); font-size: 11px; font-weight: var(--fw-bold); }

        /* Open conversation */
        .chat-thread-shell { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; }
        .chat-thread-shell__header { display: flex; align-items: center; justify-content: space-between; gap: var(--sp-2); min-height: 52px; padding: var(--sp-2) var(--sp-3); border-bottom: 1px solid var(--c-border); }
        .chat-thread-shell__identity { display: flex; align-items: center; gap: var(--sp-2); min-width: 0; }
        .chat-thread-shell__identity > div:last-child { min-width: 0; }
        .chat-thread-shell__name { margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--fs-md); font-weight: var(--fw-semibold); color: var(--c-text); }
        .chat-thread-shell__sub { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: var(--fs-xs); color: var(--c-text-muted); }
        .chat-thread-shell__body { display: flex; flex: 1 1 auto; flex-direction: column; gap: var(--sp-3); min-height: 0; overflow: auto; padding: var(--sp-3); background: var(--c-surface-muted); }
        .communications-page .chat-empty-state { flex: 1 1 auto; color: var(--c-text-muted); font-size: var(--fs-sm); }
        .communications-page .chat-empty-state .font-weight-bold { color: var(--c-text) !important; }
        .communications-page .chat-date-divider { background: var(--c-surface); border: 1px solid var(--c-border); color: var(--c-text-muted); }
        .communications-page .chat-message-meta { color: var(--c-text-muted); }
        .communications-page .chat-message-bubble { padding: var(--sp-2) var(--sp-3); border-color: var(--c-border); background: var(--c-surface); color: var(--c-text); box-shadow: none; }
        .communications-page .chat-message-bubble--mine { border-color: var(--c-primary); background: var(--c-primary); color: var(--c-on-primary); }
        .communications-page .chat-message-reaction-chip { border-color: var(--c-border); background: var(--c-surface); color: var(--c-text); box-shadow: none; }
        .communications-page .chat-message-reaction-chip.is-mine { border-color: var(--c-primary); background: var(--c-primary-soft); }
        .communications-page .chat-compose-edit { border-color: var(--c-border); background: var(--c-primary-soft); color: var(--c-text); }
        .communications-page .chat-compose-edit__cancel { color: var(--c-text-muted); }

        /* Composer: attach, message, send on one line */
        .chat-compose { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: var(--sp-2); align-items: end; margin: auto 0 0; padding: var(--sp-2) var(--sp-3); border-top: 1px solid var(--c-border); }
        .chat-compose > .chat-compose-edit, .chat-compose > .chat-compose__note { grid-column: 1 / -1; margin: 0; }
        .chat-compose__field { grid-column: 2; grid-row: 2; min-width: 0; }
        .chat-compose__attach { grid-column: 1; grid-row: 2; display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; margin: 0; cursor: pointer; }
        .chat-compose__send { grid-column: 3; grid-row: 2; height: 40px; }
        .communications-page .chat-composer-textarea { display: block; width: 100%; min-height: 40px; max-height: 120px; padding: 8px var(--sp-3); line-height: 22px; }
        .chat-composer-preview { display: flex; align-items: center; gap: var(--sp-2); width: fit-content; max-width: 100%; margin: 0 0 var(--sp-2); padding: var(--sp-2); border: 1px solid var(--c-border); border-radius: var(--r-md); background: var(--c-surface-muted); font-size: var(--fs-xs); color: var(--c-text-muted); }
        .chat-composer-preview.d-none { display: none; }
        .chat-composer-preview__image { width: 72px; height: 72px; flex: 0 0 auto; border-radius: var(--r-sm); object-fit: cover; }
        .chat-composer-preview__meta { min-width: 0; }
        .chat-composer-preview__label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: var(--fw-semibold); color: var(--c-text); }
        .chat-composer-preview__remove { flex: 0 0 auto; align-self: flex-start; }

        /* Older chats and messages */
        .communications-more { flex: 0 0 auto; margin: 0 var(--sp-3) var(--sp-2); }
        .chat-load-older { align-self: center; flex: 0 0 auto; }

        .communications-page .chat-message-system span { border: 1px solid var(--c-border); background: var(--c-surface); color: var(--c-text-muted); }

        /* Group window */
        .chat-group .modal-header, .chat-group .modal-footer { border-color: var(--c-border); }
        .chat-group .close { color: var(--c-text); text-shadow: none; }
        .chat-new .modal-content { overflow: hidden; }
        .chat-new .ds-card__header .ds-sub { display: block; }
        .chat-new__name { margin-bottom: var(--sp-3); }
        .chat-new__name.d-none { display: none; }
        .chat-new .ds-input { width: 100%; }
        .chat-new__chips { display: flex; flex-wrap: wrap; gap: var(--sp-1); margin-top: var(--sp-2); }
        .chat-new__chips:empty { display: none; }
        .chat-new__chip { padding: 2px var(--sp-2); border: 0; border-radius: 999px; background: var(--c-primary-soft); color: var(--c-primary); font-size: var(--fs-xs); font-weight: var(--fw-semibold); }
        .chat-new__list { height: min(320px, 45vh); overflow: auto; margin-top: var(--sp-2); border: 1px solid var(--c-border); border-radius: var(--r-md); }
        .chat-new__person { display: flex; align-items: center; gap: var(--sp-2); margin: 0; padding: var(--sp-2) var(--sp-3); border-bottom: 1px solid var(--c-border); font-weight: var(--fw-regular); cursor: pointer; }
        .chat-new__person.d-none { display: none; }
        .chat-new__person:hover, .chat-new__person:has(input:checked) { background: var(--c-primary-soft); }
        .chat-new__person input { flex: 0 0 auto; width: 18px; height: 18px; margin: 0; accent-color: var(--c-primary); }
        .chat-new__who { flex: 1 1 auto; min-width: 0; }
        .chat-new__title, .chat-new__who .ds-sub { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .chat-new__title { font-weight: var(--fw-semibold); color: var(--c-text); }
        .chat-new__who .ds-sub { font-weight: var(--fw-regular); }
        .chat-new__empty { margin: 0; padding: var(--sp-4); text-align: center; color: var(--c-text-muted); font-size: var(--fs-sm); }
        .chat-new__footer { display: flex; justify-content: flex-end; gap: var(--sp-2); }
        .chat-group__list { max-height: 220px; overflow: auto; border: 1px solid var(--c-border); border-radius: var(--r-md); }
        .chat-group__row { display: flex; align-items: center; gap: var(--sp-2); margin: 0; padding: var(--sp-2) var(--sp-3); border-bottom: 1px solid var(--c-border); }
        .chat-group__row:last-child { border-bottom: 0; }
        .chat-group__row.d-none { display: none; }
        .chat-group__name { flex: 1 1 auto; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

        /* Phones and small tablets: the chat list slides in over the conversation */
        @media (max-width: 991.98px) {
            .communications-grid { grid-template-columns: minmax(0, 1fr); grid-template-rows: minmax(0, 1fr); height: calc(100dvh - 190px); min-height: 420px; }
            .communications-panel--inbox { position: fixed; top: 0; bottom: 0; left: 0; z-index: 1085; width: min(88vw, 22rem); border-radius: 0; box-shadow: 0 0 42px rgba(15, 23, 42, .3); transform: translateX(-105%); transition: transform .24s ease; }
            .communications-page.is-mobile-inbox-open .communications-panel--inbox { transform: translateX(0); }
            .communications-page.is-mobile-inbox-open .communications-mobile-backdrop { display: block; position: fixed; inset: 0; z-index: 1080; background: rgba(15, 23, 42, .5); }
        }
    </style>

    <header class="ds-page-header" style="margin-bottom: var(--sp-3);">
        <div>
            <h1 class="ds-page-header__title">{{ __('Communications') }}</h1>
        </div>
        <div class="ds-page-header__actions">
            <button type="button" class="ds-btn ds-btn--primary ds-btn--sm" data-toggle="modal" data-target="#newConversationModal" data-chat-new-conversation>
                <i class="fas fa-plus" aria-hidden="true"></i>{{ __('New chat') }}
            </button>
        </div>
    </header>

    <x-flash />

    <div class="communications-grid">
        <section class="communications-panel communications-panel--inbox">
                <div class="communications-panel__header">
                    <h2 class="communications-panel__title">{{ __('Chats') }} <span class="communications-panel__count">{{ localized_number($conversations->count()) }}</span></h2>
                    <div class="communications-panel__actions">
                        <span class="conversation-card__count {{ $totalUnreadCount > 0 ? '' : 'd-none' }}" data-chat-inbox-unread-badge title="{{ __('Unread messages') }}">{{ $totalUnreadCount > 0 ? localized_number($totalUnreadCount) : '' }}</span>
                        {{-- On phones the list opens over the page header, so it needs its own "New chat" button. --}}
                        <button type="button" class="ds-btn ds-btn--primary ds-btn--sm d-lg-none" data-toggle="modal" data-target="#newConversationModal" data-chat-new-conversation>{{ __('New chat') }}</button>
                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm d-lg-none" data-chat-mobile-inbox-close>{{ __('Close') }}</button>
                    </div>
                </div>
            <div class="communications-search">
                <form action="{{ route('communications.index') }}" method="GET" class="communications-search__wrap">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ $searchQuery ?? '' }}"
                        class="communications-search__input"
                        placeholder="{{ __('Search users or chats') }}"
                        autocomplete="off"
                        data-communications-search
                    >
                </form>
                <div class="communications-search__results d-none" data-chat-user-autocomplete></div>
            </div>
                <div class="conversation-list" data-chat-conversations-list>
                    @forelse($conversations as $conversation)
                        <a
                            href="{{ route('communications.index', ['conversation' => $conversation['id']]) }}"
                            class="conversation-card {{ (int) ($activeConversation?->id ?? 0) === (int) $conversation['id'] ? 'is-active' : '' }} {{ ($conversation['unread_count'] ?? 0) > 0 ? 'conversation-card--unread' : '' }}"
                            data-communications-item
                            data-chat-conversation-link
                            data-chat-conversation-id="{{ $conversation['id'] }}"
                            data-chat-conversation-url="{{ route('communications.conversations.show', $conversation['id']) }}"
                            data-communications-text="{{ $conversation['search_text'] ?? strtolower($conversation['name'] . ' ' . $conversation['subtitle'] . ' ' . ($conversation['last_message_preview'] ?? '')) }}"
                        >
                            <span class="conversation-card__avatar {{ !($conversation['is_group'] ?? false) ? 'chat-conversation-avatar--muted' : '' }}">
                                {{ $conversation['avatar_label'] ?? 'C' }}
                            </span>
                            <span class="conversation-card__copy">
                                <span class="conversation-card__top">
                                    <span class="text-truncate">{{ $conversation['name'] }}</span>
                                    @if(($conversation['unread_count'] ?? 0) > 0)
                                        <span class="conversation-card__count">{{ $conversation['unread_count'] }}</span>
                                    @endif
                                </span>
                                <span class="conversation-card__preview">{{ $conversation['last_message_preview'] ?: __('Start the conversation') }}</span>
                                <span class="conversation-card__meta">
                                    <span>{{ $conversation['subtitle'] }}</span>
                                    <span>{{ $conversation['last_message_at'] ? \Illuminate\Support\Carbon::parse($conversation['last_message_at'])->diffForHumans(null, true, true) : '' }}</span>
                                </span>
                            </span>
                        </a>
                    @empty
                        <div class="chat-empty-state" data-communications-empty="chats">
                            <div class="chat-thread-avatar">C</div>
                            <div class="font-weight-bold text-dark">{{ __('No conversations yet') }}</div>
                            <div class="small">{{ __('Create a direct chat or a group to begin.') }}</div>
                        </div>
                    @endforelse
                </div>
                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm communications-more {{ $hasMoreChats ? '' : 'd-none' }}" data-chat-more-chats>{{ __('Show older chats') }}</button>
        </section>

        <section class="communications-panel communications-panel--thread">
            <div class="chat-thread-shell">
                <div class="chat-thread-shell__header">
                        <div class="chat-thread-shell__identity">
                            <div class="chat-thread-shell__avatar" data-chat-avatar>{{ $activeConversation ? $activeConversation->avatarLabelFor($currentUser) : 'C' }}</div>
                            <div class="min-w-0">
                                <h3 class="chat-thread-shell__name" data-chat-title>{{ $activeConversationName }}</h3>
                                <div class="chat-thread-shell__sub" data-chat-subtitle>{{ $activeConversationSubtitle }}</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm d-lg-none" data-chat-mobile-inbox-toggle>
                            {{ __('Inbox') }}
                        </button>
                        <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm {{ $activeConversation?->is_group ? '' : 'd-none' }}" data-chat-group-button data-toggle="modal" data-target="#chatGroupModal">
                            <i class="fas fa-users" aria-hidden="true"></i> {{ __('Group') }}
                        </button>
                        <span class="conversation-card__count d-none" data-chat-unread-badge></span>
                    </div>
                </div>

                <div
                    class="chat-thread-shell__body"
                    data-chat-thread
                    data-chat-last-message-id="{{ $messages->last()?->id ?? '' }}"
                    @php
                        $emptyStateHtml = '<div class="chat-empty-state"><div class="chat-thread-avatar">C</div><div class="font-weight-bold text-dark">' . e(__('No messages yet')) . '</div><div class="small">' . e(__('Send the first message to start the thread.')) . '</div></div>';
                    @endphp
                    data-empty-state-html="{{ $emptyStateHtml }}"
                >
                    @if($activeConversation)
                        @if($hasOlder)
                            <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm chat-load-older" data-chat-load-older>{{ __('Load older messages') }}</button>
                        @endif
                        @forelse($messages as $message)
                            @php $currentDay = optional($message->created_at)?->format('Y-m-d'); @endphp
                            @if($currentDay !== $lastMessageDay)
                                <div class="chat-date-divider">{{ optional($message->created_at)?->format('M d, Y') }}</div>
                                @php $lastMessageDay = $currentDay; @endphp
                            @endif

                            @if($message->is_system)
                                <div class="chat-message-system" data-chat-message-id="{{ $message->id }}"><span>{{ $message->body }}</span></div>
                                @continue
                            @endif

                            <article class="chat-message {{ (int) $message->sender_id === $currentUser->id ? 'chat-message--mine' : '' }}" data-chat-message-id="{{ $message->id }}" data-chat-message-body="{{ $message->body ?? '' }}">
                                @if((int) $message->sender_id !== $currentUser->id)
                                    <img class="chat-message-avatar" src="{{ $message->sender?->image_url ?? asset('assets/dist/img/user2-160x160.jpg') }}" alt="{{ $message->sender?->name ?? 'User' }}">
                                @endif
                                <div class="chat-message-content">
                                    @if((int) $message->sender_id !== $currentUser->id)
                                        <div class="chat-message-meta">{{ $message->sender?->name ?? 'User' }}</div>
                                    @endif
                                    <div class="chat-message-row">
                                        @php
                                            $messageReactions = $message->relationLoaded('reactions') ? $message->reactions : collect();
                                            $messageReactionGroups = $messageReactions->groupBy('reaction');
                                            $myReaction = $messageReactions->firstWhere('user_id', $currentUser->id)?->reaction;
                                        @endphp
                                        <div class="chat-message-actions">
                                            <div class="chat-message-reaction-menu" data-chat-message-reaction-menu>
                                                @foreach($reactionOptions as $reaction => $reactionMeta)
                                                    <button
                                                        type="button"
                                                        class="chat-message-reaction-option {{ $myReaction === $reaction ? 'is-active' : '' }}"
                                                        data-chat-message-react-option="{{ $reaction }}"
                                                        aria-label="{{ $reactionMeta['label'] }}"
                                                        title="{{ $reactionMeta['label'] }}"
                                                    >
                                                        <span>{{ $reactionMeta['emoji'] }}</span>
                                                    </button>
                                                @endforeach
                                            </div>
                                            @if((int) $message->sender_id === $currentUser->id)
                                                <div class="chat-message-options-menu" data-chat-message-options-menu>
                                                    <button type="button" class="chat-message-options-item" data-chat-message-edit-button>
                                                        <i class="fas fa-pen"></i>
                                                        <span>Edit</span>
                                                    </button>
                                                    <button type="button" class="chat-message-options-item is-danger" data-chat-message-delete-button>
                                                        <i class="fas fa-trash"></i>
                                                        <span>Delete</span>
                                                    </button>
                                                </div>
                                            @endif
                                            <button type="button" class="chat-message-action-button chat-message-react-button" data-chat-message-react-button aria-label="React to message" title="React to message">
                                                <i class="far fa-smile"></i>
                                            </button>
                                            @if((int) $message->sender_id === $currentUser->id)
                                                <button type="button" class="chat-message-action-button chat-message-more-button" data-chat-message-more-button aria-label="More options" title="More options">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                            @endif
                                        </div>
                                        <div class="chat-message-bubble {{ (int) $message->sender_id === $currentUser->id ? 'chat-message-bubble--mine' : '' }}" data-chat-message-bubble>
                                            @if($message->body)
                                                <div class="chat-message-text">{!! nl2br(e($message->body)) !!}</div>
                                            @endif
                                            @if($message->attachment_url)
                                                <a class="chat-message-image-link" href="{{ $message->attachment_url }}" target="_blank" rel="noreferrer">
                                                    <img src="{{ $message->attachment_url }}" alt="{{ $message->attachment_name ?? 'Attachment' }}">
                                                </a>
                                            @elseif($message->attachment_path)
                                                <div class="chat-message-file chat-message-file--missing">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                    <span>Attachment unavailable</span>
                                                </div>
                                            @endif
                                            @if($messageReactionGroups->isNotEmpty())
                                                <div class="chat-message-reactions" data-chat-message-reactions>
                                                    @foreach($messageReactionGroups as $reaction => $group)
                                                        @php $reactionMeta = $reactionOptions[$reaction] ?? ['emoji' => '✨', 'label' => ucfirst($reaction)]; @endphp
                                                        <button type="button" class="chat-message-reaction-chip {{ $myReaction === $reaction ? 'is-mine' : '' }}" data-chat-message-react-toggle="{{ $reaction }}" aria-label="{{ $reactionMeta['label'] }}">
                                                            <span>{{ $reactionMeta['emoji'] }}</span>
                                                            <span>{{ $group->count() }}</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="chat-message-time">{{ optional($message->created_at)?->format('g:i A') }}</div>
                                </div>
                            </article>
                            @empty
                            <div class="chat-empty-state">
                                <div class="chat-thread-avatar">C</div>
                                <div class="font-weight-bold text-dark">{{ __('No messages yet') }}</div>
                                <div class="small">{{ __('Send the first message to start the thread.') }}</div>
                            </div>
                        @endforelse
                    @else
                        <div class="chat-empty-state">
                            <div class="chat-thread-avatar">C</div>
                            <div class="font-weight-bold text-dark">{{ __('Choose a conversation') }}</div>
                            <div class="small">{{ __('Select a thread from the inbox or create a new one.') }}</div>
                        </div>
                    @endif
                </div>

                {{-- Always present, so it is there when the first conversation is opened. --}}
                    <div class="chat-compose {{ $activeConversation ? 'd-none' : '' }}" data-chat-no-conversation>
                        <div class="chat-compose__note text-muted small">{{ __('Pick a conversation to start chatting.') }}</div>
                    </div>
                    <form class="chat-compose {{ $activeConversation ? '' : 'd-none' }}" method="POST" action="{{ $activeConversation ? route('communications.messages.store', $activeConversation->id) : '' }}" enctype="multipart/form-data" data-chat-message-form>
                        @csrf
                        <div class="chat-compose-edit d-none" data-chat-compose-edit-bar>
                            <div>
                                <strong>{{ __('Editing message') }}</strong>
                                <div class="small text-muted">{{ __('Update the text and save the change.') }}</div>
                            </div>
                            <button type="button" class="chat-compose-edit__cancel" data-chat-compose-edit-cancel>{{ __('Cancel') }}</button>
                        </div>
                        <div class="chat-compose__note text-muted small {{ ($activePayload['can_send'] ?? true) ? 'd-none' : '' }}" data-chat-closed-note>{{ __('Nobody else in this chat can open it, so new messages cannot be sent.') }}</div>
                        <div class="chat-compose__field">
                            <div class="chat-composer-preview d-none" data-chat-attachment-preview>
                                <img data-chat-attachment-preview-image alt="{{ __('Selected attachment preview') }}" class="chat-composer-preview__image d-none">
                                <div class="chat-composer-preview__meta">
                                    <div class="chat-composer-preview__label" data-chat-attachment-preview-label></div>
                                    <div class="chat-composer-preview__hint" data-chat-attachment-preview-hint aria-live="polite">{{ __('Attachment ready to send') }}</div>
                                </div>
                                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm chat-composer-preview__remove" data-chat-attachment-remove aria-label="{{ __('Remove image') }}" title="{{ __('Remove image') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
                            </div>
                            <textarea name="body" class="form-control chat-composer-textarea" rows="1" maxlength="5000" aria-label="{{ __('Message') }}" placeholder="{{ __('Write a message...') }}" data-chat-message-input @disabled(! ($activePayload['can_send'] ?? true))>{{ old('body') }}</textarea>
                        </div>
                        <label class="ds-btn ds-btn--secondary chat-compose__attach" title="{{ __('Attach image') }}">
                            <i class="fas fa-image" aria-hidden="true"></i>
                            <span class="sr-only" data-chat-attachment-label>{{ __('Attach image') }}</span>
                            <input type="file" name="attachment" class="d-none" accept="image/*" data-chat-attachment-input data-max-kb="{{ \App\Rules\MaxImageSize::KB - 5 }}" @disabled(! ($activePayload['can_send'] ?? true))>
                        </label>
                        <button type="submit" class="ds-btn ds-btn--primary chat-compose__send" data-chat-submit @disabled(! ($activePayload['can_send'] ?? true))>
                            <span data-chat-submit-label>{{ __('Send') }}</span>
                        </button>
                    </form>
            </div>
        </section>

    </div>
</div>

<div class="modal fade chat-new" id="newConversationModal" tabindex="-1" role="dialog" aria-labelledby="newConversationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content ds-card">
            <div class="ds-card__header">
                <div>
                    <h2 class="ds-card__title" id="newConversationModalLabel">{{ __('New chat') }}</h2>
                    <span class="ds-sub">{{ __('Pick one person for a direct message, or more for a group.') }}</span>
                </div>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <form method="POST" action="{{ route('communications.conversations.store') }}" data-chat-new-form data-chat-new-picker>
                @csrf
                <div class="ds-section">
                    <div class="ds-field chat-new__name d-none" data-chat-new-name>
                        <label class="ds-field__label" for="newConversationName">{{ __('Group name') }}</label>
                        <input type="text" name="name" id="newConversationName" class="ds-input" maxlength="120" placeholder="{{ __('Optional') }}" disabled>
                    </div>
                    <input type="search" class="ds-input" data-chat-new-search aria-label="{{ __('Search people') }}" placeholder="{{ __('Search by name, email or phone') }}" autocomplete="off">
                    <div class="chat-new__chips" data-chat-new-chips aria-live="polite"></div>
                    <div class="chat-new__list" role="group" aria-label="{{ __('People') }}">
                        @forelse($users as $user)
                            <label class="chat-new__person" for="newChatPerson{{ $user->id }}" data-search-text="{{ mb_strtolower(trim($user->name . ' ' . $user->email . ' ' . ($user->employee?->phone ?? ''))) }}">
                                <span class="ds-avatar" aria-hidden="true">@if($user->image && file_exists(public_path($user->image)))<img src="{{ asset($user->image) }}" alt="">@else{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}@endif</span>
                                <span class="chat-new__who">
                                    <span class="chat-new__title">{{ $user->name }}</span>
                                    <span class="ds-sub">{{ $user->email }}</span>
                                </span>
                                <input type="checkbox" id="newChatPerson{{ $user->id }}" name="participant_ids[]" value="{{ $user->id }}" data-name="{{ $user->name }}">
                            </label>
                        @empty
                            <p class="chat-new__empty">{{ __('There is no one else to chat with yet.') }}</p>
                        @endforelse
                        <p class="chat-new__empty d-none" data-chat-new-none>{{ __('No one matches that search.') }}</p>
                    </div>
                </div>
                <div class="ds-card__footer chat-new__footer">
                    <button type="button" class="ds-btn ds-btn--secondary" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="ds-btn ds-btn--primary" data-chat-new-submit data-direct="{{ __('Start chat') }}" data-group="{{ __('Create group') }}" disabled>{{ __('Start chat') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('newConversationModal');
        const search = modal.querySelector('[data-chat-new-search]');
        const chips = modal.querySelector('[data-chat-new-chips]');
        const nameField = modal.querySelector('[data-chat-new-name]');
        const nameInput = nameField.querySelector('input');
        const submit = modal.querySelector('[data-chat-new-submit]');
        const rows = Array.from(modal.querySelectorAll('.chat-new__person'));
        const picked = () => rows.map((row) => row.querySelector('input')).filter((box) => box.checked);

        function update() {
            const boxes = picked();
            const isGroup = boxes.length > 1;

            chips.replaceChildren(...boxes.map((box) => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'chat-new__chip';
                chip.textContent = box.dataset.name + ' ×';
                chip.setAttribute('aria-label', @json(__('Remove')) + ' ' + box.dataset.name);
                chip.addEventListener('click', () => { box.checked = false; update(); });
                return chip;
            }));

            // A disabled field is not sent, so a direct chat never carries a stale group name.
            nameField.classList.toggle('d-none', !isGroup);
            nameInput.disabled = !isGroup;

            submit.disabled = boxes.length === 0;
            submit.textContent = isGroup ? `${submit.dataset.group} (${boxes.length})` : submit.dataset.direct;
        }

        function filter() {
            const term = search.value.trim().toLowerCase();
            let shown = 0;
            rows.forEach((row) => {
                const match = row.dataset.searchText.includes(term);
                row.classList.toggle('d-none', !match);
                shown += match ? 1 : 0;
            });
            modal.querySelector('[data-chat-new-none]').classList.toggle('d-none', shown > 0 || rows.length === 0);
        }

        rows.forEach((row) => row.querySelector('input').addEventListener('change', update));
        search.addEventListener('input', filter);
        // Enter in the search box must not start a chat by accident.
        search.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });

        document.addEventListener('DOMContentLoaded', function () {
            window.jQuery(modal)
                .on('show.bs.modal', function () {
                    modal.querySelector('form').reset();
                    filter();
                    update();
                })
                .on('shown.bs.modal', () => search.focus());
        });
    })();
</script>

<div class="modal fade" id="chatGroupModal" tabindex="-1" role="dialog" aria-labelledby="chatGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content ds-card chat-group">
            <div class="ds-card__header">
                <h2 class="ds-card__title" id="chatGroupModalLabel">{{ __('Group') }}</h2>
                <button type="button" class="ds-btn ds-btn--ghost ds-btn--icon ds-btn--sm" data-dismiss="modal" aria-label="{{ __('Close') }}"><i class="fas fa-times" aria-hidden="true"></i></button>
            </div>
            <div class="modal-body ds-section">
                <form class="ds-field" data-chat-group-rename data-chat-group-admin>
                    <label class="ds-field__label" for="chatGroupName">{{ __('Group name') }}</label>
                    <div class="d-flex" style="gap: var(--sp-2);">
                        <input type="text" id="chatGroupName" name="name" class="ds-input" maxlength="120" required data-chat-group-name>
                        <button type="submit" class="ds-btn ds-btn--secondary">{{ __('Save') }}</button>
                    </div>
                </form>
                <div class="ds-field">
                    <label class="ds-field__label">{{ __('Members') }}</label>
                    <div class="chat-group__list" data-chat-group-members></div>
                </div>
                <form class="ds-field" data-chat-group-add data-chat-group-admin>
                    <label class="ds-field__label" for="chatGroupFilter">{{ __('Add people') }}</label>
                    <input type="search" id="chatGroupFilter" class="ds-input mb-2" placeholder="{{ __('Search users') }}" autocomplete="off" data-chat-group-filter>
                    <div class="chat-group__list mb-2">
                        @foreach($users as $user)
                            <label class="chat-group__row" data-chat-group-candidate="{{ $user->id }}" data-search-text="{{ strtolower(trim($user->name . ' ' . $user->email . ' ' . ($user->employee?->phone ?? ''))) }}">
                                <input type="checkbox" name="participant_ids[]" value="{{ $user->id }}">
                                <span class="chat-group__name">{{ $user->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="ds-btn ds-btn--primary ds-btn--sm">{{ __('Add to group') }}</button>
                </form>
            </div>
            <div class="ds-card__footer ds-modal-footer">
                <button type="button" class="ds-btn ds-btn--secondary ds-btn--sm" data-chat-group-leave>{{ __('Leave group') }}</button>
            </div>
        </div>
    </div>
</div>
@endsection
