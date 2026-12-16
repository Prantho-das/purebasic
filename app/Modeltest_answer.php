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
