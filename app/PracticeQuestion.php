<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/** A practice exam question (App\Support\PracticeExams); same columns as exam questions, so admin.question.form edits it. */
class PracticeQuestion extends Model
{
    protected $table = 'practice_questions';
    protected $guarded = ['id'];
}
