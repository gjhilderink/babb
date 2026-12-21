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
        'kosten_type',
        'volgorde',
    ];

    public const KOSTEN_TYPES = [
        'eenmalig'      => 'Eenmalig',
        'per_deelnemer' => 'Per deelnemer',
    ];

    public function isPerDeelnemer(): bool
    {
        return $this->kosten_type === 'per_deelnemer';
    }

    /** Kosten van deze regel: eenmalig bedrag, of bedrag × aantal deelnemers. */
    public function regelTotaal(int $deelnemers): ?float
    {
        if ($this->kosten === null) {
            return null;
        }

        return $this->isPerDeelnemer()
            ? (float) $this->kosten * $deelnemers
            : (float) $this->kosten;
    }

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
