<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'event_date',
        'event_end',
        'location',
        'status',
        'max_attendees',
        'aantal_deelnemers',
        'budget',
        'notes',
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'event_end'  => 'datetime',
        'budget'     => 'decimal:2',
    ];

    public function tasks()
    {
        return $this->hasMany(EventTask::class)->orderBy('due_date')->orderBy('id');
    }

    public function costs()
    {
        return $this->hasMany(EventCost::class)->orderBy('id');
    }

    public function programma()
    {
        // Per dag in de volgorde zoals in het formulier gesleept.
        return $this->hasMany(EventProgrammaItem::class)
            ->orderBy('datum')
            ->orderBy('volgorde')
            ->orderBy('id');
    }

    /** Aantal deelnemers voor kosten per deelnemer: verwacht aantal, anders het maximum. */
    public function deelnemersVoorKosten(): int
    {
        return (int) ($this->aantal_deelnemers ?? $this->max_attendees ?? 0);
    }

    public function totalProgrammaKosten(): float
    {
        return $this->programmaKosten($this->programma);
    }

    /** Som van de regeltotalen van de gegeven programma-onderdelen (bijv. één dag). */
    public function programmaKosten($items): float
    {
        $deelnemers = $this->deelnemersVoorKosten();

        return (float) collect($items)->sum(fn ($p) => $p->regelTotaal($deelnemers) ?? 0);
    }

    public function isMeerdaags(): bool
    {
        return $this->event_end && ! $this->event_end->isSameDay($this->event_date);
    }

    public function totalCosts(): float
    {
        return (float) $this->costs->sum('amount');
    }

    public function openTasksCount(): int
    {
        return $this->tasks->whereIn('status', ['open', 'bezig'])->count();
    }
}
