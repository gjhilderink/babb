<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Een seizoen van een afdrachtoverzicht dat is vrijgegeven voor wie het alleen mag inzien. */
class AfdrachtVrijgave extends Model
{
    protected $table = 'afdracht_vrijgaven';

    protected $fillable = [
        'soort',
        'jaar',
        'vrijgegeven_op',
        'vrijgegeven_door',
    ];

    protected $casts = [
        'jaar'           => 'integer',
        'vrijgegeven_op' => 'datetime',
    ];

    public function door(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vrijgegeven_door');
    }
}
