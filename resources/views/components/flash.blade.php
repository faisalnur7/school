{{--
    Flash messages for compact list pages: session('success') and session('error').
    layouts.master does not print them, so every page that redirects back with one needs this.
    Put it between the page header and the first card.
--}}
@if (session('success'))
    <div class="alert alert-success" role="status" style="margin-bottom: var(--sp-3);">
        <i class="fas fa-check-circle mr-1" aria-hidden="true"></i> {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger" role="alert" style="margin-bottom: var(--sp-3);">
        <i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i> {{ session('error') }}
    </div>
@endif
