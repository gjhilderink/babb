@extends('layouts.app')
@section('title', $event->title . ' – BABB Portaal')

@section('content')
@php
    $statusColors = [
        'concept'     => 'bg-gray-100 text-gray-600',
        'bevestigd'   => 'bg-blue-100 text-blue-700',
        'afgerond'    => 'bg-green-100 text-green-700',
        'geannuleerd' => 'bg-red-100 text-red-600',
    ];
    $taskColors = [
        'open'   => 'bg-red-100 text-red-600',
        'bezig'  => 'bg-yellow-100 text-yellow-700',
        'gereed' => 'bg-green-100 text-green-700',
    ];
@endphp

<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ route('events.index') }}" class="text-gray-400 hover:text-gray-700 text-sm">&larr; Evenementen</a>
        <h1 class="text-2xl font-bold text-gray-900">{{ $event->title }}</h1>
        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $statusColors[$event->status] }}">
            {{ ucfirst($event->status) }}
        </span>
    </div>
    <div class="flex flex-wrap gap-2">
        @acl('events.manage')
        <a href="{{ route('events.edit', $event) }}"
           class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            Bewerken
        </a>
        @endacl
        @acl('events.manage')
        <form method="POST" action="{{ route('events.destroy', $event) }}"
              onsubmit="return confirm('Evenement verwijderen?')">
            @csrf @method('DELETE')
            <button type="submit"
                    class="border border-red-300 hover:bg-red-50 text-red-600 text-sm font-medium px-4 py-2 rounded-lg">
                Verwijderen
            </button>
        </form>
        @endacl
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Linkerkolom --}}
    <div class="lg:col-span-2 space-y-6">

        {{-- Details --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm mb-4">
                <div>
                    <dt class="text-gray-500 mb-1">Datum</dt>
                    @if ($event->isMeerdaags())
                    <dd class="font-medium">{{ $event->event_date->format('d-m-Y') }} – {{ $event->event_end->format('d-m-Y') }}</dd>
                    <dd class="text-gray-500">{{ $event->event_date->format('H:i') }} – {{ $event->event_end->format('H:i') }}
                        ({{ (int) $event->event_date->copy()->startOfDay()->diffInDays($event->event_end->copy()->startOfDay()) + 1 }} dagen)
                    </dd>
                    @else
                    <dd class="font-medium">{{ $event->event_date->format('d-m-Y') }}</dd>
                    <dd class="text-gray-500">{{ $event->event_date->format('H:i') }}
                        @if ($event->event_end) – {{ $event->event_end->format('H:i') }} @endif
                    </dd>
                    @endif
                </div>
                @if ($event->location)
                <div>
                    <dt class="text-gray-500 mb-1">Locatie</dt>
                    <dd class="font-medium">{{ $event->location }}</dd>
                </div>
                @endif
                @if ($event->max_attendees)
                <div>
                    <dt class="text-gray-500 mb-1">Max. deelnemers</dt>
                    <dd class="font-medium">{{ $event->max_attendees }}</dd>
                </div>
                @endif
                @if ($event->aantal_deelnemers !== null)
                <div>
                    <dt class="text-gray-500 mb-1">Verwacht aantal deelnemers</dt>
                    <dd class="font-medium">{{ $event->aantal_deelnemers }}</dd>
                </div>
                @endif
            </dl>
            @if ($event->description)
            <p class="text-sm text-gray-700 mt-2 pt-4 border-t border-gray-100">{{ $event->description }}</p>
            @endif
            @if ($event->notes)
            <p class="text-xs text-gray-400 mt-3 pt-3 border-t border-gray-100 italic">{{ $event->notes }}</p>
            @endif
        </div>

        {{-- Programma --}}
        @php
            $programmaPerDag = $event->programma->groupBy(fn ($p) => $p->datum->format('Y-m-d'));
            $programmaKosten = $event->totalProgrammaKosten();
            $deelnemers = $event->deelnemersVoorKosten();
        @endphp
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                <h2 class="font-semibold text-gray-800">Programma</h2>
                <div class="flex flex-wrap items-center gap-3">
                    @if ($programmaKosten > 0)
                    <span class="text-sm font-semibold text-gray-700">
                        Kosten: &euro; {{ number_format($programmaKosten, 2, ',', '.') }}
                    </span>
                    @endif
                    @if ($programmaPerDag->isNotEmpty() || $event->openTasksCount() > 0)
                    <a href="{{ route('events.programma-pdf', $event) }}" target="_blank"
                       class="text-xs border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium px-3 py-1.5 rounded-lg"
                       title="Programma en openstaande taken, zonder kosten">
                        &#128438; PDF
                    </a>
                    <a href="{{ route('events.programma-pdf', [$event, 'kosten' => 1]) }}" target="_blank"
                       class="text-xs border border-gray-300 hover:bg-gray-50 text-gray-700 font-medium px-3 py-1.5 rounded-lg"
                       title="Programma en openstaande taken, inclusief kosten per onderdeel en de begroting">
                        &#128438; PDF met kosten
                    </a>
                    @endif
                </div>
            </div>
            @if ($programmaPerDag->isEmpty())
                <p class="px-5 py-4 text-sm text-gray-400">
                    Nog geen programma.
                    @acl('events.manage')
                    <a href="{{ route('events.edit', $event) }}" class="text-bb-green-600 hover:underline ml-1">Programma toevoegen</a>
                    @endacl
                </p>
            @else
                @php $kanSlepen = \App\Services\AclService::allowed('events.manage'); @endphp
                <div id="programma-lijst" data-url="{{ route('events.programma-volgorde', $event) }}">
                @if ($kanSlepen)
                <p class="px-5 pt-2 text-xs text-gray-400">
                    Versleep een onderdeel aan het greepje (&#8942;&#8942;) of gebruik &#9650;/&#9660; om de volgorde of dag te wijzigen.
                    <span id="programma-status" class="ml-2 font-medium text-bb-green-700"></span>
                </p>
                @endif
                @foreach ($programmaPerDag as $dag => $items)
                @php $dagKosten = $event->programmaKosten($items); @endphp
                <div class="{{ ! $loop->first ? 'border-t border-gray-200' : '' }}" data-dag>
                    <div class="px-5 py-3 bg-green-50 border-b-2 border-bb-green-600 flex justify-between items-center gap-3">
                        <div class="flex items-center gap-2">
                            @if ($programmaPerDag->count() > 1 || $event->isMeerdaags())
                            <span class="bg-bb-green-600 text-white text-xs font-semibold px-2 py-0.5 rounded">Dag {{ $loop->iteration }}</span>
                            @endif
                            <span class="text-base font-bold text-bb-green-800">
                                {{ ucfirst(\Illuminate\Support\Carbon::parse($dag)->translatedFormat('l j F Y')) }}
                            </span>
                        </div>
                        @if ($dagKosten > 0)
                        <span class="text-sm text-gray-600">&euro; {{ number_format($dagKosten, 2, ',', '.') }}</span>
                        @endif
                    </div>
                    <ul class="divide-y divide-gray-100 min-h-[2.5rem]" data-datum="{{ $dag }}">
                        @foreach ($items as $item)
                        <li class="px-5 py-3 flex gap-4 bg-white" data-id="{{ $item->id }}">
                            @if ($kanSlepen)
                            <div class="flex flex-col items-center justify-center gap-1 -ml-2 shrink-0 select-none">
                                <button type="button" data-omhoog title="Omhoog" class="text-gray-300 hover:text-gray-700 text-[10px] leading-none px-1">&#9650;</button>
                                <span data-greep title="Slepen om te verplaatsen" class="cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700 leading-none px-1">&#8942;&#8942;</span>
                                <button type="button" data-omlaag title="Omlaag" class="text-gray-300 hover:text-gray-700 text-[10px] leading-none px-1">&#9660;</button>
                            </div>
                            @endif
                            <div class="w-24 shrink-0 text-sm font-medium text-gray-700 tabular-nums">
                                @if ($item->startTijdKort())
                                    {{ $item->startTijdKort() }}@if ($item->eindTijdKort()) – {{ $item->eindTijdKort() }}@endif
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="text-sm text-gray-800 font-medium">{{ $item->onderdeel }}</div>
                                @if ($item->locatie)
                                    <div class="text-xs text-gray-500">{{ $item->locatie }}</div>
                                @endif
                                @if ($item->toelichting)
                                    <div class="text-xs text-gray-500 mt-0.5">{{ $item->toelichting }}</div>
                                @endif
                            </div>
                            @if ($item->kosten !== null)
                            <div class="shrink-0 text-right text-sm text-gray-700 tabular-nums">
                                <div class="font-medium">&euro; {{ number_format($item->regelTotaal($deelnemers), 2, ',', '.') }}</div>
                                <div class="text-xs text-gray-400">
                                    @if ($item->isPerDeelnemer())
                                        &euro; {{ number_format($item->kosten, 2, ',', '.') }} p.p. &times; {{ $deelnemers }}
                                    @else
                                        eenmalig
                                    @endif
                                </div>
                            </div>
                            @endif
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endforeach
                </div>
                @if ($programmaKosten > 0)
                <div class="px-5 py-3 bg-gray-50 border-t border-gray-200 flex justify-between text-sm rounded-b-xl">
                    <span class="font-semibold text-gray-700">
                        Totaal programma
                        @if ($event->programma->contains(fn ($p) => $p->isPerDeelnemer() && $p->kosten !== null))
                            <span class="font-normal text-xs text-gray-400 ml-1">(per deelnemer gerekend met {{ $deelnemers }} deelnemers)</span>
                        @endif
                    </span>
                    <span class="font-bold tabular-nums">&euro; {{ number_format($programmaKosten, 2, ',', '.') }}</span>
                </div>
                @endif
            @endif
        </div>

        {{-- Taken --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                <h2 class="font-semibold text-gray-800">Wat moet er geregeld worden?</h2>
                <span class="text-xs text-gray-400">
                    {{ $event->tasks->where('status', 'gereed')->count() }} / {{ $event->tasks->count() }} gereed
                </span>
            </div>
            @if ($event->tasks->isEmpty())
                <p class="px-5 py-4 text-sm text-gray-400">Geen taken vastgelegd.</p>
            @else
            <ul class="divide-y divide-gray-100">
                @foreach ($event->tasks as $task)
                <li class="px-5 py-3 flex items-center gap-4">
                    {{-- Status toggle --}}
                    <fieldset class="contents" @disabled(! \App\Services\AclService::allowed('events.manage'))>
                    <form method="POST" action="{{ route('event-tasks.status', $task) }}">
                        @csrf @method('PATCH')
                        @php
                            $next = ['open' => 'bezig', 'bezig' => 'gereed', 'gereed' => 'open'];
                        @endphp
                        <input type="hidden" name="status" value="{{ $next[$task->status] }}">
                        <button type="submit" title="Klik om status te wijzigen"
                                class="px-2 py-0.5 rounded-full text-xs font-medium cursor-pointer {{ $taskColors[$task->status] }}">
                            {{ ucfirst($task->status) }}
                        </button>
                    </form>
                    </fieldset>
                    <div class="flex-1 min-w-0">
                        <span class="text-sm {{ $task->status === 'gereed' ? 'line-through text-gray-400' : 'text-gray-800' }}">
                            {{ $task->description }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-gray-400 shrink-0">
                        @if ($task->assigned_to)
                            <span class="font-medium text-gray-600">{{ $task->assigned_to }}</span>
                        @endif
                        @if ($task->due_date)
                            <span class="{{ $task->due_date->isPast() && $task->status !== 'gereed' ? 'text-red-500 font-medium' : '' }}">
                                {{ $task->due_date->format('d-m-Y') }}
                            </span>
                        @endif
                    </div>
                </li>
                @endforeach
            </ul>
            @endif
        </div>

        {{-- Kosten --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center gap-3">
                <h2 class="font-semibold text-gray-800">Kosten</h2>
                <div class="flex items-center gap-3">
                    @if ($event->costs->count() > 0)
                    <span class="text-sm font-semibold text-gray-700">
                        Totaal: &euro; {{ number_format($event->totalCosts(), 2, ',', '.') }}
                    </span>
                    @endif
                    @if ($event->costs->filter(fn($c) => $c->receipt_path)->isNotEmpty())
                    @acl('events.manage')
                    <form method="POST" action="{{ route('events.mail-declaratie', $event) }}"
                          onsubmit="return confirm('Declaratie mailen naar visionair.babb@mailtobasecone.com?')">
                        @csrf
                        <button type="submit"
                                class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium px-3 py-1.5 rounded-lg">
                            ✉ Declaratie mailen
                        </button>
                    </form>
                    @endacl
                    @endif
                </div>
            </div>
            @if ($event->costs->isEmpty())
                <p class="px-5 py-4 text-sm text-gray-400">Geen kosten vastgelegd.</p>
            @else
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Omschrijving</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Categorie</th>
                        <th class="px-4 py-2 text-right font-semibold text-gray-600">Bedrag</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Betaald door</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Betaaldatum</th>
                        <th class="px-4 py-2 text-left font-semibold text-gray-600">Bijlage</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($event->costs as $cost)
                    <tr>
                        <td class="px-4 py-3 text-gray-800">{{ $cost->description }}</td>
                        <td class="px-4 py-3 text-gray-500">{{ $cost->category ?: '—' }}</td>
                        <td class="px-4 py-3 text-right font-medium">&euro; {{ number_format($cost->amount, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $cost->paid_by ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ $cost->paid_at ? $cost->paid_at->format('d-m-Y') : '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($cost->receipt_path)
                            <div class="flex items-center gap-2 flex-wrap">
                                <a href="{{ asset($cost->receipt_path) }}" target="_blank"
                                   class="text-xs bg-blue-50 text-blue-700 hover:bg-blue-100 font-medium px-2 py-1 rounded">
                                    Bekijken
                                </a>
                                @acl('events.manage')
                                <form method="POST" action="{{ route('event-costs.receipt.delete', $cost) }}"
                                      onsubmit="return confirm('Bijlage verwijderen?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-500 hover:text-red-700 px-1">Verwijderen</button>
                                </form>
                                @endacl
                            </div>
                            @else
                            @acl('events.manage')
                            <form method="POST" action="{{ route('event-costs.receipt', $cost) }}"
                                  enctype="multipart/form-data" id="receipt-form-{{ $cost->id }}">
                                @csrf
                                <input type="file" id="receipt-{{ $cost->id }}" name="receipt"
                                       accept=".pdf,.jpg,.jpeg,.png"
                                       style="display:none"
                                       onchange="document.getElementById('receipt-form-{{ $cost->id }}').submit()">
                                <button type="button"
                                        onclick="document.getElementById('receipt-{{ $cost->id }}').click()"
                                        style="font-size:0.75rem;background:#f3f4f6;color:#374151;font-weight:500;padding:3px 10px;border-radius:6px;border:1px solid #d1d5db;cursor:pointer;white-space:nowrap">
                                    &#8593; Uploaden
                                </button>
                            </form>
                            @endacl
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50">
                        <td colspan="2" class="px-4 py-3 font-semibold text-gray-700">Totaal</td>
                        <td class="px-4 py-3 text-right font-bold">&euro; {{ number_format($event->totalCosts(), 2, ',', '.') }}</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table></div>
            @endif
        </div>

    </div>

    {{-- Rechterkolom: samenvatting --}}
    <div class="space-y-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-3 text-sm">Overzicht</h3>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Taken open</dt>
                    <dd class="font-medium text-red-600">{{ $event->tasks->whereIn('status', ['open','bezig'])->count() }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500">Taken gereed</dt>
                    <dd class="font-medium text-green-600">{{ $event->tasks->where('status','gereed')->count() }}</dd>
                </div>
            </dl>
        </div>

        {{-- Budget vs. kosten --}}
        @php
            $totalCosts = $event->totalCosts();
            $budget     = (float) $event->budget;
            $resterend  = $budget - $totalCosts;
            $pct        = $budget > 0 ? min(100, round($totalCosts / $budget * 100)) : 0;
            $overBudget = $budget > 0 && $totalCosts > $budget;
        @endphp

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <h3 class="font-semibold text-gray-800 mb-3 text-sm">Budget</h3>
            <dl class="space-y-2 text-sm">
                @if ($event->budget)
                <div class="flex justify-between">
                    <dt class="text-gray-500">Begroting</dt>
                    <dd class="font-medium">&euro; {{ number_format($budget, 2, ',', '.') }}</dd>
                </div>
                @endif
                @if ($programmaKosten > 0)
                <div class="flex justify-between">
                    <dt class="text-gray-500">Kosten programma</dt>
                    <dd class="font-medium">&euro; {{ number_format($programmaKosten, 2, ',', '.') }}</dd>
                </div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-gray-500">Werkelijke kosten</dt>
                    <dd class="font-medium">&euro; {{ number_format($totalCosts, 2, ',', '.') }}</dd>
                </div>
                @if ($event->budget)
                <div class="flex justify-between pt-2 border-t border-gray-100">
                    <dt class="text-gray-500">{{ $overBudget ? 'Overschrijding' : 'Resterend' }}</dt>
                    <dd class="font-bold {{ $overBudget ? 'text-red-600' : 'text-green-600' }}">
                        &euro; {{ number_format(abs($resterend), 2, ',', '.') }}
                    </dd>
                </div>
                {{-- Voortgangsbalk --}}
                <div class="pt-1">
                    <div class="flex justify-between text-xs text-gray-400 mb-1">
                        <span>{{ $pct }}% gebruikt</span>
                        @if ($overBudget)
                            <span class="text-red-500 font-medium">Over budget</span>
                        @endif
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-2">
                        <div class="h-2 rounded-full {{ $overBudget ? 'bg-red-500' : ($pct > 80 ? 'bg-yellow-400' : 'bg-green-500') }}"
                             style="width: {{ $pct }}%"></div>
                    </div>
                </div>
                @endif
            </dl>
        </div>
    </div>
</div>
@acl('events.manage')
<script>
// Programma verslepen op de detailpagina. Na een wijziging wordt de nieuwe
// volgorde (en dag) opgeslagen en de pagina herladen voor tijden/subtotalen.
(() => {
    const lijst = document.getElementById('programma-lijst');
    if (!lijst) return;
    const status = document.getElementById('programma-status');
    let gesleept = null, beginVolgorde = '';

    const volgorde = () => [...lijst.querySelectorAll('li[data-id]')]
        .map(li => ({ id: Number(li.dataset.id), datum: li.closest('ul[data-datum]').dataset.datum }));

    const opslaan = () => {
        status.textContent = 'Opslaan…';
        fetch(lijst.dataset.url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': @json(csrf_token()),
            },
            body: JSON.stringify({ items: volgorde() }),
        }).then(r => {
            if (!r.ok) throw new Error(r.status);
            location.reload();
        }).catch(() => {
            status.textContent = 'Opslaan mislukt, herlaad de pagina.';
            status.classList.replace('text-bb-green-700', 'text-red-600');
        });
    };

    // Alleen via het greepje slepen, zodat tekst selecteren blijft werken.
    lijst.addEventListener('mousedown', e => {
        const greep = e.target.closest('[data-greep]');
        if (greep) greep.closest('li').draggable = true;
    });
    lijst.addEventListener('mouseup', e => {
        const li = e.target.closest('li[data-id]');
        if (li && !gesleept) li.draggable = false;
    });

    lijst.addEventListener('dragstart', e => {
        const li = e.target.closest('li[data-id]');
        if (!li || !li.draggable) return;
        gesleept = li;
        beginVolgorde = JSON.stringify(volgorde());
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', li.dataset.id); // nodig voor Firefox
        requestAnimationFrame(() => li.classList.add('opacity-40'));
    });

    lijst.addEventListener('dragover', e => {
        if (!gesleept) return;
        e.preventDefault();
        const doel = e.target.closest('li[data-id]');
        if (doel && doel !== gesleept) {
            const r = doel.getBoundingClientRect();
            e.clientY > r.top + r.height / 2 ? doel.after(gesleept) : doel.before(gesleept);
            return;
        }
        // Boven de dagkop: als eerste onderdeel van die dag plaatsen.
        const dag = !doel && e.target.closest('[data-dag]');
        if (dag) {
            const ul = dag.querySelector('ul[data-datum]');
            if (ul.firstElementChild !== gesleept) ul.prepend(gesleept);
        }
    });

    lijst.addEventListener('drop', e => { if (gesleept) e.preventDefault(); });

    lijst.addEventListener('dragend', () => {
        if (!gesleept) return;
        gesleept.classList.remove('opacity-40');
        gesleept.draggable = false;
        gesleept = null;
        if (JSON.stringify(volgorde()) !== beginVolgorde) opslaan();
    });

    // Omhoog/omlaag, ook over de grens van een dag heen.
    lijst.addEventListener('click', e => {
        const knop = e.target.closest('[data-omhoog], [data-omlaag]');
        if (!knop) return;
        const li = knop.closest('li[data-id]');
        const ul = li.parentElement;
        const dagen = [...lijst.querySelectorAll('ul[data-datum]')];
        const d = dagen.indexOf(ul);
        if (knop.hasAttribute('data-omhoog')) {
            if (li.previousElementSibling) li.previousElementSibling.before(li);
            else if (d > 0) dagen[d - 1].append(li);
            else return;
        } else {
            if (li.nextElementSibling) li.nextElementSibling.after(li);
            else if (d < dagen.length - 1) dagen[d + 1].prepend(li);
            else return;
        }
        opslaan();
    });
})();
</script>
@endacl
@endsection

