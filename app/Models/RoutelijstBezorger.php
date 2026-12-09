<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Het bestuurslid dat in een bepaald jaar het eindejaarsgeschenk bij een lid bezorgt. */
class RoutelijstBezorger extends Model
{
    protected $table = 'routelijst_bezorgers';

    protected $fillable = [
        'member_id',
        'jaar',
        'user_id',
    ];

    protected $casts = [
        'member_id' => 'integer',
        'jaar'      => 'integer',
        'user_id'   => 'integer',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
