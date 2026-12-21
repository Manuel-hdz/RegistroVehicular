<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssistantQuestion extends Model
{
    /** Preguntas contestadas que puede hacer cada usuario al día. */
    public const DAILY_LIMIT = 20;

    protected $fillable = ['user_id', 'screen', 'question', 'answer', 'input_tokens', 'output_tokens'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
