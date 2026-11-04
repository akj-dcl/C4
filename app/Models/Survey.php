<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Survey extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_anonymous' => 'boolean',
        'requires_login' => 'boolean',
        'one_response_per_user' => 'boolean',
        'shuffle_questions' => 'boolean',
        'show_progress_bar' => 'boolean',
        'allow_edit_response' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function channel()
    {
        return $this->belongsTo(Channel::class);
    }

    public function sections()
    {
        return $this->hasMany(SurveySection::class)->orderBy('sort_order');
    }

    public function responses()
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function collaborators()
    {
        return $this->hasMany(SurveyCollaborator::class);
    }
}
