<?php

namespace App;
use App\Question;
use App\Modeltest_answer_detail;
use Illuminate\Database\Eloquent\Model;

class Modeltest_answer extends Model
{
	protected $table = 'modeltest_answers';
	public $timestamps = false;
	protected $fillable = ['student_id', 'modeltest_id', 'created_at'];

	public function answer_details(){
		return $this->hasMany(Modeltest_answer_detail::class);
	}

	public function students(){
    	return $this->belongsTo('App\Student','student_id','id');
    }

    	public function student(){
    	return $this->hasMany('App\Student','id','student_id');
    }

    public function modeltest()
    {
        return $this->belongsTo('App\Modeltest');
    }

    /**
     * Score as a share of the exam's total marks (kept in modeltests.exam_in_minutes):
     * the saved percentage when there is one, else marks / total. Capped at 100 because
     * some exams have their total marks set lower than their questions are worth.
     */
    public function scorePercent()
    {
        if ($this->percentage !== null) {
            return round(min(100, (float) $this->percentage), 1);
        }
        $total = $this->modeltest ? (float) $this->modeltest->exam_in_minutes : 0;
        return $total > 0 ? round(min(100, (float) $this->point / $total * 100), 1) : null;
    }

    /**
     * Totals for a student's exam history: how many, average and best score, passed.
     */
    public static function summaryFor($studentId)
    {
        $results = static::resultsOf($studentId)->get();
        $scores = $results->map(function ($r) { return $r->scorePercent(); })->filter(function ($s) { return $s !== null; });
        return [
            'count'  => $results->count(),
            'avg'    => $scores->count() ? round($scores->avg(), 1) : null,
            'best'   => $scores->count() ? $scores->max() : null,
            'passed' => $results->where('pass_status', 'Passed')->count(),
            'graded' => $results->whereIn('pass_status', ['Passed', 'Failed'])->count(),
        ];
    }

    /**
     * A student's exam results, newest first, with their exam loaded.
     * A result is a submitted exam, or one the old system recorded (status 0 but with
     * questions). Status 0 with no questions is an exam that was only opened: no marks.
     */
    public function scopeResultsOf($query, $studentId)
    {
        return $query->where('student_id', $studentId)
            ->whereHas('modeltest')
            ->where(function ($q) {
                $q->where('action_status', 1)->orWhere('total_questions', '>', 0);
            })
            ->with('modeltest')
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc');
    }
}
