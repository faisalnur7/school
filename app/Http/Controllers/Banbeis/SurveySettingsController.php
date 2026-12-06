<?php

namespace App\Http\Controllers\Banbeis;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\BanbeisSurvey;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SurveySettingsController extends Controller
{
    public function index()
    {
        $sessions = AcademicSession::orderByDesc('id')->get();
        $surveys = BanbeisSurvey::whereIn('academic_session_id', $sessions->pluck('id'))->get()->keyBy('academic_session_id');

        return view('pages.banbeis.surveys.index', compact('sessions', 'surveys'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'academic_session_id' => ['required', 'integer', 'exists:academic_sessions,id', Rule::unique('banbeis_surveys', 'academic_session_id')],
            'reference_date' => ['nullable', 'date'],
            'age_reference_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'academic_session_id.unique' => __('This session already has BANBEIS survey settings.'),
        ]);

        $session = AcademicSession::findOrFail($data['academic_session_id']);
        BanbeisSurvey::create(array_merge(
            BanbeisSurvey::defaultsFor($session),
            array_filter($data, fn ($value) => $value !== null),
        ));

        return redirect($request->input('return_to') && str_starts_with($request->input('return_to'), url('/')) ? $request->input('return_to') : route('banbeis.surveys.index'))
            ->with('success', __('BANBEIS survey settings saved.'));
    }

    public function update(Request $request, BanbeisSurvey $survey)
    {
        $survey->update($request->validate([
            'reference_date' => ['required', 'date'],
            'age_reference_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]));

        return redirect()->route('banbeis.surveys.index')->with('success', __('BANBEIS survey settings saved.'));
    }
}
