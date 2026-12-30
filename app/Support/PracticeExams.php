<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Practice exams: timed exams by subject / chapter that students may take as often as they like.
 *
 * - Questions use the exam question format: MCQ (is_multi 1, each option true or false) and
 *   SBA (is_multi 0, one best answer).
 * - Marks are set per exam: a correct SBA earns sba_mark and a wrong one loses sba_negative;
 *   each MCQ option judged right earns mcq_mark and each judged wrong loses mcq_negative.
 *   A blank question or option scores 0. Total marks = SBAs × sba_mark + MCQ options × mcq_mark.
 * - Who may take it: every logged-in student ('all') or students with an approved, running
 *   enrolment in one of the exam's batches ('batches').
 * - The timer is kept on the server (deadline_at). Answers are saved while the student works, so
 *   when time runs out or the page is closed, what was saved is marked. A submit arriving after
 *   the deadline (plus GRACE seconds for a slow connection) uses only the saved answers.
 *
 * Answers (JSON): {"<question id>": <option id>} for an SBA and
 *                 {"<question id>": {"<option id>": 1 (true) | 0 (false)}} for an MCQ.
 */
class PracticeExams
{
    const GRACE = 120;
    const ACCESS = ['all' => 'Every logged-in student', 'batches' => 'Students of chosen batches'];

    public static function ready()
    {
        return Schema::hasTable('practice_exams') && Schema::hasTable('practice_attempts');
    }

    // ----- who may take it ---------------------------------------------------------------------

    public static function batchesOf($examId)
    {
        return DB::table('practice_exam_batches')->where('practice_exam_id', $examId)->pluck('batch_id')->map(function ($b) { return (int) $b; })->all();
    }

    public static function runningBatches($studentId)
    {
        return DB::table('batch_students')->where('student_id', $studentId)->where('enroll_status', 1)
            ->where('subscription_end', '>=', Carbon::today()->toDateString())
            ->pluck('batch_id')->map(function ($b) { return (int) $b; })->unique()->values()->all();
    }

    /** Why this student can't take the exam (a sentence for them), or null when they can. */
    public static function refusal($exam, $studentId)
    {
        if (!$exam || !(int) $exam->is_active) {
            return 'This practice exam is not open.';
        }
        if ($exam->access === 'batches' && !array_intersect(self::batchesOf($exam->id), self::runningBatches($studentId))) {
            return 'This practice exam is for students of particular courses. Your enrolment there needs to be approved and running.';
        }
        if (!DB::table('practice_questions')->where('practice_exam_id', $exam->id)->exists()) {
            return 'This practice exam has no questions yet.';
        }
        return null;
    }

    /** Open exams this student may take, with subject and chapter names. */
    public static function visibleFor($studentId)
    {
        if (!self::ready()) return collect();
        $running = self::runningBatches($studentId);
        $forBatches = $running ? DB::table('practice_exam_batches')->whereIn('batch_id', $running)->pluck('practice_exam_id')->all() : [];
        return DB::table('practice_exams as e')
            ->leftJoin('categories as s', 's.id', '=', 'e.subject_id')
            ->leftJoin('chapters as c', 'c.id', '=', 'e.chapter_id')
            ->where('e.is_active', 1)
            ->where(function ($q) use ($forBatches) {
                $q->where('e.access', 'all')->orWhereIn('e.id', $forBatches ?: [0]);
            })
            ->whereExists(function ($q) { $q->select(DB::raw(1))->from('practice_questions as pq')->whereColumn('pq.practice_exam_id', 'e.id'); })
            ->orderBy('s.serial')->orderBy('s.name')->orderBy('c.serial')->orderBy('c.name')->orderBy('e.serial')->orderBy('e.id')
            ->select('e.*', 's.name as subject_name', 'c.name as chapter_name')
            ->get();
    }

    // ----- marks -------------------------------------------------------------------------------

    /** Questions, MCQ options and total marks of an exam (or of the given question ids). */
    public static function totals($exam, array $questionIds = null)
    {
        $q = DB::table('practice_questions')->where('practice_exam_id', $exam->id);
        if ($questionIds !== null) $q->whereIn('id', $questionIds ?: [0]);
        $questions = $q->get(['id', 'is_multi']);
        $mcqIds = $questions->where('is_multi', 1)->pluck('id')->all();
        $sba = $questions->count() - count($mcqIds);
        $mcqOptions = $mcqIds ? DB::table('practice_options')->whereIn('question_id', $mcqIds)->count() : 0;
        return [
            'questions' => $questions->count(), 'sba' => $sba, 'mcq' => count($mcqIds), 'mcq_options' => $mcqOptions,
            'total' => round($sba * (float) $exam->sba_mark + $mcqOptions * (float) $exam->mcq_mark, 2),
        ];
    }

    public static function num($n)
    {
        $s = rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
        return $s === '-0' ? '0' : $s;
    }

    /** Questions of an attempt in the order shown, each with its options. */
    public static function questionsFor($attempt)
    {
        $order = json_decode((string) $attempt->question_order, true) ?: [];
        $questions = DB::table('practice_questions')->whereIn('id', $order ?: [0])->get()->keyBy('id');
        $options = DB::table('practice_options')->whereIn('question_id', $order ?: [0])->orderBy('id')->get()->groupBy('question_id');
        $out = [];
        foreach ($order as $qid) {
            if (!isset($questions[$qid])) continue;   // deleted since
            $q = $questions[$qid];
            $q->options = $options[$qid] ?? collect();
            $out[] = $q;
        }
        return collect($out);
    }

    /** Keep only answers that fit the attempt's questions and options. */
    public static function cleanAnswers($questions, $raw)
    {
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);
        $clean = [];
        foreach ($questions as $q) {
            if (!array_key_exists($q->id, $raw) && !array_key_exists((string) $q->id, $raw)) continue;
            $a = $raw[$q->id] ?? $raw[(string) $q->id];
            $ids = $q->options->pluck('id')->map(function ($i) { return (int) $i; })->all();
            if ((int) $q->is_multi === 1) {
                if (!is_array($a)) continue;
                $marks = [];
                foreach ($a as $oid => $v) {
                    if (in_array((int) $oid, $ids, true) && ($v === 1 || $v === 0 || $v === '1' || $v === '0' || $v === true || $v === false)) {
                        $marks[(string) (int) $oid] = (int) (bool) $v;
                    }
                }
                if ($marks) $clean[(string) $q->id] = $marks;
            } elseif (is_scalar($a) && in_array((int) $a, $ids, true)) {
                $clean[(string) $q->id] = (int) $a;
            }
        }
        return $clean;
    }

    /**
     * Mark answers. Returns the attempt's numbers and, per question id, what each option earned:
     * ['score', 'total', 'sba_right', 'sba_wrong', 'mcq_right', 'mcq_wrong', 'unanswered', 'per' => [qid => mark]]
     */
    public static function grade($exam, $questions, array $answers)
    {
        $r = ['score' => 0.0, 'total' => 0.0, 'sba_right' => 0, 'sba_wrong' => 0, 'mcq_right' => 0, 'mcq_wrong' => 0, 'unanswered' => 0, 'per' => []];
        foreach ($questions as $q) {
            $a = $answers[(string) $q->id] ?? null;
            $mark = 0.0;
            if ((int) $q->is_multi === 1) {
                $r['total'] += $q->options->count() * (float) $exam->mcq_mark;
                if (!is_array($a) || !$a) {
                    $r['unanswered']++;
                } else {
                    foreach ($q->options as $o) {
                        if (!array_key_exists((string) $o->id, $a)) continue;
                        if ((int) $a[(string) $o->id] === (int) (bool) $o->correct_or_not) {
                            $r['mcq_right']++;
                            $mark += (float) $exam->mcq_mark;
                        } else {
                            $r['mcq_wrong']++;
                            $mark -= (float) $exam->mcq_negative;
                        }
                    }
                }
            } else {
                $r['total'] += (float) $exam->sba_mark;
                if ($a === null) {
                    $r['unanswered']++;
                } else {
                    $right = $q->options->first(function ($o) use ($a) { return (int) $o->id === (int) $a; });
                    if ($right && (int) $right->correct_or_not === 1) {
                        $r['sba_right']++;
                        $mark = (float) $exam->sba_mark;
                    } else {
                        $r['sba_wrong']++;
                        $mark = -(float) $exam->sba_negative;
                    }
                }
            }
            $r['per'][$q->id] = round($mark, 2);
            $r['score'] += $mark;
        }
        $r['score'] = round($r['score'], 2);
        $r['total'] = round($r['total'], 2);
        return $r;
    }

    // ----- attempts ----------------------------------------------------------------------------

    /** The running attempt (finishing it first when its time is over), or a new one. */
    public static function start($exam, $studentId)
    {
        $running = DB::table('practice_attempts')->where('practice_exam_id', $exam->id)->where('student_id', $studentId)
            ->where('status', 'running')->orderBy('id', 'desc')->first();
        if ($running && !self::expired($running)) {
            return $running;
        }
        if ($running) {
            self::finish($running, null);
        }
        $ids = DB::table('practice_questions')->where('practice_exam_id', $exam->id)->orderBy('serial')->orderBy('id')->pluck('id')->all();
        if ($exam->shuffle) shuffle($ids);
        $now = Carbon::now();
        $id = DB::table('practice_attempts')->insertGetId([
            'practice_exam_id' => $exam->id, 'student_id' => $studentId, 'status' => 'running',
            'started_at' => $now, 'deadline_at' => $now->copy()->addMinutes(max(1, (int) $exam->duration_minutes)),
            'question_order' => json_encode(array_map('intval', $ids)), 'answers' => '{}',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        return DB::table('practice_attempts')->where('id', $id)->first();
    }

    /** Past the deadline and the grace time: answers can no longer change. */
    public static function expired($attempt)
    {
        return Carbon::now()->gt(Carbon::parse($attempt->deadline_at)->addSeconds(self::GRACE));
    }

    public static function secondsLeft($attempt)
    {
        return max(0, Carbon::now()->diffInSeconds(Carbon::parse($attempt->deadline_at), false));
    }

    /** Save answers of a running attempt. False when it can't change any more. */
    public static function save($attempt, $raw)
    {
        if ($attempt->status !== 'running' || self::expired($attempt)) {
            return false;
        }
        $answers = self::cleanAnswers(self::questionsFor($attempt), $raw);
        DB::table('practice_attempts')->where('id', $attempt->id)->where('status', 'running')
            ->update(['answers' => json_encode($answers, JSON_FORCE_OBJECT), 'updated_at' => Carbon::now()]);
        return true;
    }

    /**
     * Mark and close an attempt. $posted are the answers the page sent (null: use the saved ones);
     * they count only while the time (plus GRACE) has not run out.
     */
    public static function finish($attempt, $posted)
    {
        return DB::transaction(function () use ($attempt, $posted) {
            $a = DB::table('practice_attempts')->where('id', $attempt->id)->lockForUpdate()->first();
            if (!$a || $a->status !== 'running') {
                return $a;
            }
            $exam = DB::table('practice_exams')->where('id', $a->practice_exam_id)->first();
            $questions = self::questionsFor($a);
            $useSaved = $posted === null || self::expired($a);
            $answers = self::cleanAnswers($questions, $useSaved ? $a->answers : $posted);
            $g = self::grade($exam, $questions, $answers);
            $pct = $g['total'] > 0 ? round($g['score'] * 100 / $g['total'], 1) : 0;
            $now = Carbon::now();
            DB::table('practice_attempts')->where('id', $a->id)->update([
                'status' => 'submitted', 'answers' => json_encode($answers, JSON_FORCE_OBJECT),
                'submitted_at' => $now->gt(Carbon::parse($a->deadline_at)) && $useSaved ? Carbon::parse($a->deadline_at) : $now,
                'score' => $g['score'], 'total_marks' => $g['total'], 'percentage' => $pct,
                'passed' => $exam->pass_percent !== null ? ($pct >= (int) $exam->pass_percent ? 1 : 0) : null,
                'sba_right' => $g['sba_right'], 'sba_wrong' => $g['sba_wrong'], 'mcq_right' => $g['mcq_right'], 'mcq_wrong' => $g['mcq_wrong'],
                'unanswered' => $g['unanswered'], 'timed_out' => $now->gt(Carbon::parse($a->deadline_at)) ? 1 : 0,
                'updated_at' => $now,
            ]);
            return DB::table('practice_attempts')->where('id', $a->id)->first();
        });
    }

    /** Close this student's attempts whose time is over (so results show without reopening). */
    public static function finishExpired($studentId)
    {
        $old = DB::table('practice_attempts')->where('student_id', $studentId)->where('status', 'running')
            ->where('deadline_at', '<', Carbon::now()->subSeconds(self::GRACE))->get();
        foreach ($old as $a) {
            self::finish($a, null);
        }
    }

    public static function durationText($attempt)
    {
        if (!$attempt->submitted_at) return '';
        $s = max(0, Carbon::parse($attempt->started_at)->diffInSeconds(Carbon::parse($attempt->submitted_at)));
        return $s >= 60 ? floor($s / 60) . ' min ' . ($s % 60) . ' s' : $s . ' s';
    }
}
