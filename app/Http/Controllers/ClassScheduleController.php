<?php

namespace App\Http\Controllers;

use App\Models\ClassSchedule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class ClassScheduleController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $kind = in_array($request->query('kind'), ['teaching', 'assembly', 'tiffin', 'prayer'], true) ? $request->query('kind') : null;
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';

        $filtered = ClassSchedule::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($kind, fn ($query) => $query->where('kind', $kind));

        $counts = (clone $filtered)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active')
            ->first();
        $tabCounts = [
            'all' => (int) $counts->total,
            'active' => (int) $counts->active,
            'inactive' => (int) $counts->total - (int) $counts->active,
        ];

        $schedules = $filtered
            ->when($status !== 'all', fn ($query) => $query->where('is_active', $status === 'active'))
            ->withCount('routines')
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        return view('pages.class-schedules.index', compact('schedules', 'search', 'kind', 'status', 'tabCounts'));
    }

    public function create()
    {
        $otherSchedules = ClassSchedule::orderBy('start_time')->get();

        return view('pages.class-schedules.create', compact('otherSchedules'));
    }

    public function store(Request $request)
    {
        ClassSchedule::create($this->validateData($request));

        return redirect()->route('class-schedules.index')->with('success', 'Time schedule created successfully.');
    }

    public function edit(int $id)
    {
        $schedule = ClassSchedule::findOrFail($id);

        $otherSchedules = ClassSchedule::whereKeyNot($id)->orderBy('start_time')->get();

        return view('pages.class-schedules.edit', compact('schedule', 'otherSchedules'));
    }

    public function update(Request $request, int $id)
    {
        $schedule = ClassSchedule::findOrFail($id);
        $data = $this->validateData($request, $schedule);

        if ($schedule->routines()->exists() && ($data['kind'] !== 'teaching' || ! $data['is_active'])) {
            abort(422, 'This schedule is used by routines. Move those routines before deactivating or changing its type.');
        }

        DB::transaction(function () use ($schedule, $data) {
            $schedule->update($data);
            $schedule->routines()->auditedUpdate([
                'start_time' => $data['start_time'],
                'end_time' => $data['end_time'],
            ]);
        });

        return redirect()->route('class-schedules.index')->with('success', 'Time schedule updated successfully.');
    }

    public function destroy(int $id)
    {
        $schedule = ClassSchedule::findOrFail($id);

        if ($schedule->routines()->exists()) {
            return back()->withErrors(['schedule' => 'This time schedule is used by a class routine and cannot be deleted.']);
        }

        $schedule->delete();

        return redirect()->route('class-schedules.index')->with('success', 'Time schedule deleted successfully.');
    }

    private function validateData(Request $request, ?ClassSchedule $schedule = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'kind' => ['required', Rule::in(['teaching', 'assembly', 'tiffin', 'prayer'])],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'sort_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $overlap = ClassSchedule::query()
            ->where('id', '<>', $schedule?->id ?? 0)
            ->where('start_time', '<', $data['end_time'])
            ->where('end_time', '>', $data['start_time'])
            ->orderBy('start_time')
            ->first();

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_time' => __('This time overlaps :name (:start – :end).', [
                    'name' => $overlap->name,
                    'start' => $overlap->formatted_start_time,
                    'end' => $overlap->formatted_end_time,
                ]),
            ]);
        }

        if ($data['kind'] === 'teaching' && empty($data['is_active'])) {
            $data['is_active'] = false;
        } else {
            $data['is_active'] = $request->boolean('is_active');
        }

        return $data;
    }
}
