<?php

namespace App\Http\Controllers;

use App\Models\AuditChange;
use App\Models\AuditTrail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AuditTrailController extends Controller
{
    public function index(Request $request): View
    {
        $event = in_array($request->input('event'), ['created', 'updated', 'deleted'], true) ? $request->input('event') : 'all';
        $search = trim((string) $request->input('search'));
        $username = trim((string) $request->input('user'));
        $module = trim((string) $request->input('module'));
        $from = $this->date($request->input('from'));
        $to = $this->date($request->input('to'));

        $filtered = AuditTrail::query()
            ->when($search !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('important_description', 'like', "%{$search}%")
                ->orWhere('action_name', 'like', "%{$search}%")
                ->orWhereHas('changes', fn (Builder $q) => $q->where('record_label', 'like', "%{$search}%"))))
            ->when($username !== '', fn (Builder $q) => $q->where('username', $username))
            ->when($module !== '', fn (Builder $q) => $q->where(fn (Builder $q) => $q
                ->where('module', $module)
                ->orWhereHas('changes', fn (Builder $q) => $q->where('module', $module))))
            ->when($from, fn (Builder $q) => $q->whereDate('action_date', '>=', $from))
            ->when($to, fn (Builder $q) => $q->whereDate('action_date', '<=', $to));

        $counts = (clone $filtered)->toBase()->selectRaw('event, COUNT(*) as total')->groupBy('event')->pluck('total', 'event');
        $tabCounts = [
            'all' => (int) $counts->sum(),
            'created' => (int) ($counts['created'] ?? 0),
            'updated' => (int) ($counts['updated'] ?? 0),
            'deleted' => (int) ($counts['deleted'] ?? 0),
        ];

        $auditTrails = $filtered
            ->when($event !== 'all', fn (Builder $q) => $q->where('event', $event))
            ->latest('action_date')->latest('action_time')->latest('id')
            ->paginate(25)->withQueryString();

        $usernames = AuditTrail::query()->distinct()->orderBy('username')->pluck('username');
        $modules = AuditTrail::query()->whereNotNull('module')->distinct()->pluck('module')
            ->merge(AuditChange::query()->distinct()->pluck('module'))->unique()->sort()->values();
        $hasFilters = $search !== '' || $username !== '' || $module !== '' || $from || $to;

        return view('pages.security.index', compact(
            'auditTrails', 'tabCounts', 'event', 'search', 'username', 'module', 'usernames', 'modules', 'hasFilters'
        ));
    }

    public function show(AuditTrail $auditTrail): View
    {
        $changes = $auditTrail->changes()->paginate(50);

        return view('pages.security.show', compact('auditTrail', 'changes'));
    }

    private function date(?string $value): ?Carbon
    {
        if (! preg_match('#^\d{1,2}/\d{1,2}/\d{4}$#', (string) $value)) {
            return null;
        }

        return Carbon::createFromFormat('d/m/Y', $value)->startOfDay();
    }
}
