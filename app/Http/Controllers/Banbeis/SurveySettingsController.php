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
            'academic_session_id.unique' => __('This session already has annual survey settings.'),
        ]);

        $session = AcademicSession::findOrFail($data['academic_session_id']);
        BanbeisSurvey::create(array_merge(
            BanbeisSurvey::defaultsFor($session),
            array_filter($data, fn ($value) => $value !== null),
        ));

        return redirect($this->sameSiteUrl((string) $request->input('return_to'), $request) ?? route('annual-survey.surveys.index'))
            ->with('success', __('Annual survey settings saved.'));
    }

    /** The URL to go back to, only when it points at this site (never another host). */
    private function sameSiteUrl(string $url, Request $request): ?string
    {
        $parts = parse_url($url);

        return $url !== '' && $parts !== false
            && in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            && ($parts['host'] ?? null) === $request->getHost()
            ? $url
            : null;
    }

    public function update(Request $request, BanbeisSurvey $survey)
    {
        $survey->update($request->validate([
            'reference_date' => ['required', 'date'],
            'age_reference_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]));

        return redirect()->route('annual-survey.surveys.index')->with('success', __('Annual survey settings saved.'));
    }
}
