<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SurveyQuestion extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_required' => 'boolean',
        'config' => 'array',
    ];

    public function section()
    {
        return $this->belongsTo(SurveySection::class, 'survey_section_id');
    }

    public function options()
    {
        return $this->hasMany(SurveyQuestionOption::class)->orderBy('sort_order');
    }

    public function validations()
    {
        return $this->hasMany(SurveyQuestionValidation::class);
    }

    public function logic()
    {
        return $this->hasMany(SurveyQuestionLogic::class)->orderBy('sort_order');
    }

    public function answers()
    {
        return $this->hasMany(SurveyAnswer::class);
    }
}
