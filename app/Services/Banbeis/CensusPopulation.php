<?php

namespace App\Services\Banbeis;

use App\Models\AcademicSession;
use App\Models\BanbeisSurvey;
use App\Models\StudentAcademicInformation;
use App\Models\StudentStatusLog;
use Illuminate\Support\Collection;

/**
 * The students BANBEIS counts for a session: every enrolment of the session that was
 * on the roll on the survey's reference date.
 *
 * - The student's admission date is empty or on/before the reference date.
 * - The enrolment's latest status log dated on/before the reference date is not a checkout
 *   (no log means active; a restore after a checkout makes it active again).
 *
 * created_at is deliberately ignored: schools often enter students after the reference date.
 * Bound as a singleton, so the population is loaded once per request.
 */
class CensusPopulation
{
    /** @var array<int, Collection> */
    private array $cache = [];

    /** @return Collection<int, StudentAcademicInformation> */
    public function for(AcademicSession $session): Collection
    {
        return $this->cache[$session->id] ??= $this->load($session);
    }

    public function survey(AcademicSession $session): ?BanbeisSurvey
    {
        return BanbeisSurvey::forSession($session);
    }

    /**
     * The latest status log of each enrolment, optionally only logs dated on/before a date.
     * Ties on the same date go to the later log.
     *
     * @return Collection<int, StudentStatusLog> keyed by enrolment id
     */
    public function latestLogs(Collection|array $enrolmentIds, ?string $onOrBefore = null): Collection
    {
        $ids = collect($enrolmentIds)->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return $ids->chunk(1000)->flatMap(fn (Collection $chunk) => StudentStatusLog::query()
            ->whereIn('student_academic_information_id', $chunk->all())
            ->when($onOrBefore, fn ($query) => $query->whereDate('effective_date', '<=', $onOrBefore))
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get())
            ->keyBy('student_academic_information_id'); // later rows overwrite earlier ones: the latest wins
    }

    private function load(AcademicSession $session): Collection
    {
        $survey = $this->survey($session);
        if (! $survey) {
            return collect();
        }
        $date = $survey->reference_date->toDateString();

        $enrolments = StudentAcademicInformation::query()
            ->where('academic_session_id', $session->id)
            ->whereHas('student', fn ($query) => $query
                ->where(fn ($q) => $q->whereNull('admission_date')->orWhereDate('admission_date', '<=', $date)))
            ->with([
                'student:id,student_cid,full_name_en,full_name_bn,gender,religion,date_of_birth,admission_date,is_ethnic_minority,ethnic_group_id,disable',
                'student.ethnicGroup',
                'student.disabilityTypes',
                'schoolClass:id,name_en,name_bn,order',
                'section.shift',
                'section.version',
                'group',
                'stipendProgramme',
            ])
            ->orderBy('id')
            ->get();

        $checkedOut = $this->latestLogs($enrolments->pluck('id'), $date)
            ->filter(fn (StudentStatusLog $log) => $log->action === StudentStatusLog::ACTION_CHECKOUT);

        // A plain collection of models: reports map it to ids and names, which an Eloquent collection mishandles when empty.
        return $enrolments->reject(fn (StudentAcademicInformation $e) => $checkedOut->has($e->id))->values()->toBase();
    }
}
