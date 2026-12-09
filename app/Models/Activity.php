<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Activity extends Model
{
    use HasFactory;

    /** The values the activities.type column accepts */
    public const TYPES = ['surf', 'windsurf', 'kayak', 'atv', 'hot air balloon'];

    protected $dates = ['date'];

    protected $fillable = [
        'type', 'date', 'notes', 'client_id'
    ];

    protected $hidden = [
        'paid',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }
}
