<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventProgrammaItem extends Model
{
    protected $table = 'event_programma_items';

    protected $fillable = [
        'event_id',
        'datum',
        'start_tijd',
        'eind_tijd',
        'onderdeel',
        'locatie',
        'toelichting',
        'kosten',
        'volgorde',
    ];

    protected $casts = [
        'datum'  => 'date',
        'kosten' => 'decimal:2',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /** Tijd als "HH:MM" (database kan "HH:MM:SS" teruggeven). */
    public function startTijdKort(): ?string
    {
        return $this->start_tijd ? substr($this->start_tijd, 0, 5) : null;
    }

    public function eindTijdKort(): ?string
    {
        return $this->eind_tijd ? substr($this->eind_tijd, 0, 5) : null;
    }
}
