<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobCandidateStage extends Model
{
    protected $fillable = ['job_candidate_id', 'stage', 'stage_on', 'result', 'notes', 'user_id'];

    protected $casts = ['stage_on' => 'date'];
}
