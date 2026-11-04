<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyQuestionLogic extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function question()
    {
        return $this->belongsTo(SurveyQuestion::class, 'survey_question_id');
    }

    public function targetSection()
    {
        return $this->belongsTo(SurveySection::class, 'target_section_id');
    }

    public function targetQuestion()
    {
        return $this->belongsTo(SurveyQuestion::class, 'target_question_id');
    }
}
