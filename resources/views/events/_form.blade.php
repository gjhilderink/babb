{{-- Basisgegevens --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6">
    <h2 class="font-semibold text-gray-800 mb-4">Evenementgegevens</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Naam <span class="text-red-500">*</span></label>
            <input type="text" name="title" value="{{ old('title', $event->title ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                   placeholder="bijv. Nieuwjaarsborrel 2026">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Startdatum en -tijd <span class="text-red-500">*</span></label>
            <input type="datetime-local" name="event_date"
                   value="{{ old('event_date', isset($event) ? $event->event_date?->format('Y-m-d\TH:i') : '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Einddatum en -tijd</label>
            <input type="datetime-local" name="event_end"
                   value="{{ old('event_end', isset($event) ? $event->event_end?->format('Y-m-d\TH:i') : '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Locatie</label>
            <input type="text" name="location" value="{{ old('location', $event->location ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                   placeholder="bijv. Raadzaal, Amsterdam">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
            <select name="status" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                @foreach (['concept' => 'Concept', 'bevestigd' => 'Bevestigd', 'afgerond' => 'Afgerond', 'geannuleerd' => 'Geannuleerd'] as $val => $label)
                    <option value="{{ $val }}" @selected(old('status', $event->status ?? 'concept') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Max. deelnemers</label>
            <input type="number" name="max_attendees" min="1"
                   value="{{ old('max_attendees', $event->max_attendees ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                   placeholder="Leeg = onbeperkt">
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Verwacht aantal deelnemers</label>
            <input type="number" name="aantal_deelnemers" min="0"
                   value="{{ old('aantal_deelnemers', $event->aantal_deelnemers ?? '') }}"
                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                   placeholder="Leeg = max. deelnemers">
            <p class="text-xs text-gray-400 mt-1">Hiermee worden kosten per deelnemer in het programma uitgerekend.</p>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Begroting</label>
            <div class="relative">
                <span class="absolute left-3 top-2 text-gray-400 text-sm">&euro;</span>
                <input type="number" name="budget" step="0.01" min="0"
                       value="{{ old('budget', $event->budget ?? '') }}"
                       class="w-full border border-gray-300 rounded-lg pl-7 pr-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                       placeholder="0,00">
            </div>
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Beschrijving</label>
            <textarea name="description" rows="3"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                      placeholder="Waar gaat het evenement over?">{{ old('description', $event->description ?? '') }}</textarea>
        </div>
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-gray-700 mb-1">Notities</label>
            <textarea name="notes" rows="2"
                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-bb-green-600"
                      placeholder="Interne notities…">{{ old('notes', $event->notes ?? '') }}</textarea>
        </div>
    </div>
</div>

{{-- Programma --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6" x-data="programmaForm()">
    <div class="flex flex-wrap justify-between items-center gap-2 mb-1">
        <h2 class="font-semibold text-gray-800">Programma</h2>
        <div class="flex gap-4">
            <button type="button" @click="add()" class="text-sm text-bb-green-600 hover:text-bb-green-800 font-medium">+ Onderdeel toevoegen</button>
            <button type="button" @click="addVolgendeDag()" class="text-sm text-bb-green-600 hover:text-bb-green-800 font-medium">+ Volgende dag</button>
        </div>
    </div>
    <p class="text-xs text-gray-400 mb-4">Het tijdschema, ook over meerdere dagen. Versleep een onderdeel aan het greepje (&#8942;&#8942;) om de volgorde te wijzigen; sleep je het tussen onderdelen van een andere dag, dan verhuist het naar die dag.</p>

    <div class="space-y-3" @dragend="dragEnd()">
        <template x-for="(item, i) in items" :key="item._id">
          <div>
            {{-- Dagkop boven het eerste onderdeel van elke dag --}}
            <div x-show="nieuweDag(i)"
                 class="flex items-center gap-2 px-3 py-2 mb-3 bg-green-50 border-b-2 border-bb-green-600 rounded-t-lg"
                 :class="i > 0 ? 'mt-6' : ''">
                <span x-show="aantalDagen() > 1"
                      class="bg-bb-green-600 text-white text-xs font-semibold px-2 py-0.5 rounded"
                      x-text="'Dag ' + dagNummer(item.datum)"></span>
                <span class="text-base font-bold text-bb-green-800" x-text="dagLabel(item.datum)"></span>
            </div>
            <div class="relative border rounded-lg p-3 pl-9 bg-gray-50 transition-opacity"
                 :class="{
                     'opacity-40': dragFrom === i,
                     'border-gray-200': overIndex !== i,
                     'border-bb-green-600': overIndex === i,
                 }"
                 :draggable="handleActief === i"
                 @dragstart="dragStart($event, i)"
                 @dragover.prevent="dragOver($event, i)"
                 @drop.prevent="drop()">
                {{-- Invoegpositie --}}
                <div x-show="overIndex === i && dragFrom !== null" x-cloak
                     class="absolute left-0 right-0 h-1 bg-bb-green-600 rounded-full pointer-events-none"
                     :class="overAfter ? '-bottom-2' : '-top-2'"></div>

                {{-- Greep + omhoog/omlaag --}}
                <div class="absolute left-1.5 top-2 bottom-2 flex flex-col items-center justify-between">
                    <button type="button" @click="move(i, -1)" :disabled="i === 0" title="Omhoog"
                            class="text-gray-400 hover:text-gray-700 disabled:opacity-20 text-xs leading-none px-1">&#9650;</button>
                    <span class="cursor-grab active:cursor-grabbing text-gray-400 hover:text-gray-700 select-none text-lg leading-none px-1"
                          title="Slepen om te verplaatsen"
                          @mousedown="handleActief = i" @mouseup="handleActief = null">&#8942;&#8942;</span>
                    <button type="button" @click="move(i, 1)" :disabled="i === items.length - 1" title="Omlaag"
                            class="text-gray-400 hover:text-gray-700 disabled:opacity-20 text-xs leading-none px-1">&#9660;</button>
                </div>

                <div class="grid grid-cols-12 gap-2 items-start">
                    <div class="col-span-12 md:col-span-2">
                        <input type="date" :name="`programma[${i}][datum]`" x-model="item.datum" title="Dag"
                               class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    </div>
                    <div class="col-span-6 md:col-span-1">
                        <input type="time" :name="`programma[${i}][start_tijd]`" x-model="item.start_tijd" title="Begintijd"
                               class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    </div>
                    <div class="col-span-6 md:col-span-1">
                        <input type="time" :name="`programma[${i}][eind_tijd]`" x-model="item.eind_tijd" title="Eindtijd"
                               class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                    </div>
                    <div class="col-span-12 md:col-span-5">
                        <input type="text" :name="`programma[${i}][onderdeel]`" x-model="item.onderdeel"
                               placeholder="Onderdeel * (bijv. Ontvangst met koffie)"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-11 md:col-span-2">
                        <input type="text" :name="`programma[${i}][locatie]`" x-model="item.locatie"
                               placeholder="Locatie"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-1 flex items-center justify-center pt-1">
                        <button type="button" @click="remove(i)" class="text-red-400 hover:text-red-600 text-xl leading-none">&times;</button>
                    </div>
                    <div class="col-span-12 md:col-span-6">
                        <input type="text" :name="`programma[${i}][toelichting]`" x-model="item.toelichting"
                               placeholder="Toelichting (optioneel)"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                    </div>
                    <div class="col-span-5 md:col-span-2">
                        <div class="relative">
                            <span class="absolute left-2 top-2 text-gray-400 text-sm">&euro;</span>
                            <input type="number" :name="`programma[${i}][kosten]`" x-model="item.kosten"
                                   step="0.01" min="0" placeholder="0,00" title="Kosten"
                                   class="w-full border border-gray-300 rounded-lg pl-6 pr-2 py-2 text-sm text-right">
                        </div>
                    </div>
                    <div class="col-span-7 md:col-span-2">
                        <select :name="`programma[${i}][kosten_type]`" x-model="item.kosten_type" title="Soort kosten"
                                class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                            <option value="eenmalig">Eenmalig</option>
                            <option value="per_deelnemer">Per deelnemer</option>
                        </select>
                    </div>
                    <div class="col-span-12 md:col-span-2 text-right text-sm pt-2 tabular-nums">
                        <template x-if="item.kosten !== '' && item.kosten !== null">
                            <div>
                                <span x-show="item.kosten_type === 'per_deelnemer'" class="text-xs text-gray-400"
                                      x-text="'× ' + deelnemers + ' ='"></span>
                                <span class="font-semibold text-gray-800" x-text="'€ ' + euro(regelTotaal(item))"></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
          </div>
        </template>

        <template x-if="items.length === 0">
            <p class="text-sm text-gray-400 py-2">Nog geen programma. Klik op "+ Onderdeel toevoegen".</p>
        </template>

        <template x-if="items.length > 0">
            <div class="flex flex-wrap justify-between gap-2 pt-2 border-t border-gray-100 text-sm">
                <span class="text-xs text-gray-400" x-show="heeftPerDeelnemer()">
                    Kosten per deelnemer gerekend met <strong x-text="deelnemers"></strong> deelnemers
                    <span x-show="deelnemers === 0" class="text-orange-500">— vul het verwachte aantal deelnemers in</span>
                </span>
                <span class="ml-auto font-semibold text-gray-700">Kosten programma: &euro; <span x-text="totalFormatted()" class="ml-1"></span></span>
            </div>
        </template>
    </div>
</div>

{{-- Taken --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 mb-6" x-data="taskForm()">
    <div class="flex justify-between items-center mb-4">
        <h2 class="font-semibold text-gray-800">Wat moet er geregeld worden?</h2>
        <button type="button" @click="add()" class="text-sm text-bb-green-600 hover:text-bb-green-800 font-medium">+ Taak toevoegen</button>
    </div>

    <div class="space-y-3">
        <template x-for="(task, i) in tasks" :key="i">
            <div class="grid grid-cols-12 gap-2 items-start">
                <div class="col-span-12 md:col-span-5">
                    <input type="text" :name="`tasks[${i}][description]`" x-model="task.description"
                           placeholder="Omschrijving taak *"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="col-span-12 md:col-span-3">
                    <select :name="`tasks[${i}][assigned_to]`" x-model="task.assigned_to"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        <option value="">— Wie doet het? —</option>
                        <template x-for="u in users" :key="u.id">
                            <option :value="u.name" :selected="task.assigned_to === u.name" x-text="u.name"></option>
                        </template>
                    </select>
                </div>
                <div class="col-span-6 md:col-span-2">
                    <input type="date" :name="`tasks[${i}][due_date]`" x-model="task.due_date"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="col-span-5 md:col-span-1">
                    <select :name="`tasks[${i}][status]`" x-model="task.status"
                            class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm">
                        <option value="open">Open</option>
                        <option value="bezig">Bezig</option>
                        <option value="gereed">Gereed</option>
                    </select>
                </div>
                <div class="col-span-1 flex items-center justify-center pt-1">
                    <button type="button" @click="remove(i)" class="text-red-400 hover:text-red-600 text-xl leading-none">&times;</button>
                </div>
            </div>
        </template>

        <template x-if="tasks.length === 0">
            <p class="text-sm text-gray-400 py-2">Nog geen taken. Klik op "+ Taak toevoegen".</p>
        </template>
    </div>
</div>

{{-- Kosten --}}
<div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6" x-data="costForm()">
    <div class="flex justify-between items-center mb-4">
        <h2 class="font-semibold text-gray-800">Kosten</h2>
        <button type="button" @click="add()" class="text-sm text-bb-green-600 hover:text-bb-green-800 font-medium">+ Kostenpost toevoegen</button>
    </div>

    <div class="space-y-3">
        <template x-for="(cost, i) in costs" :key="i">
            <div class="grid grid-cols-12 gap-2 items-start">
                <div class="col-span-12 md:col-span-4">
                    <input type="text" :name="`costs[${i}][description]`" x-model="cost.description"
                           placeholder="Omschrijving *"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="col-span-6 md:col-span-2">
                    <div class="relative">
                        <span class="absolute left-3 top-2 text-gray-400 text-sm">&euro;</span>
                        <input type="number" :name="`costs[${i}][amount]`" x-model="cost.amount"
                               step="0.01" min="0" placeholder="0,00"
                               class="w-full border border-gray-300 rounded-lg pl-7 pr-3 py-2 text-sm text-right">
                    </div>
                </div>
                <div class="col-span-6 md:col-span-2">
                    <input type="text" :name="`costs[${i}][category]`" x-model="cost.category"
                           placeholder="Categorie"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="col-span-6 md:col-span-2">
                    <input type="text" :name="`costs[${i}][paid_by]`" x-model="cost.paid_by"
                           placeholder="Betaald door"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                </div>
                <div class="col-span-5 md:col-span-1">
                    <input type="date" :name="`costs[${i}][paid_at]`" x-model="cost.paid_at"
                           class="w-full border border-gray-300 rounded-lg px-2 py-2 text-sm"
                           title="Betaaldatum">
                </div>
                <div class="col-span-1 flex items-center justify-center pt-1">
                    <input type="hidden" :name="`costs[${i}][receipt_path]`" :value="cost.receipt_path ?? ''">
                    <button type="button" @click="remove(i)" class="text-red-400 hover:text-red-600 text-xl leading-none">&times;</button>
                </div>
            </div>
        </template>

        <template x-if="costs.length === 0">
            <p class="text-sm text-gray-400 py-2">Nog geen kosten vastgelegd.</p>
        </template>

        <template x-if="costs.length > 0">
            <div class="flex justify-end pt-2 border-t border-gray-100 text-sm font-semibold text-gray-700">
                Totaal: &euro; <span x-text="totalFormatted()" class="ml-1"></span>
            </div>
        </template>
    </div>
</div>

@php
    $initialTasks = old('tasks');
    if ($initialTasks === null) {
        $initialTasks = [];
        if (isset($event)) {
            foreach ($event->tasks as $t) {
                $initialTasks[] = [
                    'description' => $t->description,
                    'assigned_to' => $t->assigned_to ?? '',
                    'status'      => $t->status,
                    'due_date'    => $t->due_date ? $t->due_date->format('Y-m-d') : '',
                ];
            }
        }
    }

    $initialCosts = old('costs');
    if ($initialCosts === null) {
        $initialCosts = [];
        if (isset($event)) {
            foreach ($event->costs as $c) {
                $initialCosts[] = [
                    'description'  => $c->description,
                    'amount'       => $c->amount,
                    'category'     => $c->category ?? '',
                    'paid_by'      => $c->paid_by ?? '',
                    'paid_at'      => $c->paid_at ? $c->paid_at->format('Y-m-d') : '',
                    'receipt_path' => $c->receipt_path ?? '',
                ];
            }
        }
    }

    $initialProgramma = old('programma');
    if ($initialProgramma === null) {
        $initialProgramma = [];
        if (isset($event)) {
            foreach ($event->programma as $p) {
                $initialProgramma[] = [
                    'datum'       => $p->datum->format('Y-m-d'),
                    'start_tijd'  => $p->startTijdKort() ?? '',
                    'eind_tijd'   => $p->eindTijdKort() ?? '',
                    'onderdeel'   => $p->onderdeel,
                    'locatie'     => $p->locatie ?? '',
                    'toelichting' => $p->toelichting ?? '',
                    'kosten'      => $p->kosten ?? '',
                    'kosten_type' => $p->kosten_type ?? 'eenmalig',
                ];
            }
        }
    }
@endphp

<script>
function programmaForm() {
    const startDag = () => (document.querySelector('[name=event_date]')?.value || '').slice(0, 10);
    const volgendeDag = (d) => {
        if (!d) return startDag();
        const dt = new Date(d + 'T12:00:00');
        dt.setDate(dt.getDate() + 1);
        return dt.toISOString().slice(0, 10);
    };
    let volgnummer = 0;
    const metId = (p) => ({ kosten_type: 'eenmalig', ...p, _id: ++volgnummer });
    // Verwacht aantal deelnemers, anders het maximum (zelfde regel als op de server).
    const leesDeelnemers = () => {
        const verwacht = document.querySelector('[name=aantal_deelnemers]')?.value ?? '';
        const max = document.querySelector('[name=max_attendees]')?.value ?? '';
        return parseInt(verwacht !== '' ? verwacht : max) || 0;
    };
    const leeg = (datum) => metId({ datum, start_tijd: '', eind_tijd: '', onderdeel: '', locatie: '', toelichting: '', kosten: '', kosten_type: 'eenmalig' });
    return {
        items: @json(array_values($initialProgramma)).map(metId),
        handleActief: null, // index waarvan het greepje is vastgepakt
        deelnemers: leesDeelnemers(),
        init() {
            ['aantal_deelnemers', 'max_attendees'].forEach(n => document.querySelector(`[name=${n}]`)
                ?.addEventListener('input', () => { this.deelnemers = leesDeelnemers(); }));
        },
        regelTotaal(p) {
            const k = parseFloat(p.kosten) || 0;
            return p.kosten_type === 'per_deelnemer' ? k * this.deelnemers : k;
        },
        heeftPerDeelnemer() { return this.items.some(p => p.kosten_type === 'per_deelnemer' && p.kosten !== ''); },
        euro(b) { return b.toLocaleString('nl-NL', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
        dragFrom: null,
        overIndex: null,
        overAfter: false,
        nieuweDag(i) {
            return i === 0 || this.items[i - 1].datum !== this.items[i].datum;
        },
        /** Unieke dagen in datumvolgorde, voor "Dag 1", "Dag 2", … */
        dagen() {
            return [...new Set(this.items.map(p => p.datum).filter(Boolean))].sort();
        },
        aantalDagen()  { return this.dagen().length; },
        dagNummer(d)   { return this.dagen().indexOf(d) + 1; },
        dagLabel(d) {
            if (!d) return 'Geen dag gekozen';
            const s = new Date(d + 'T12:00:00').toLocaleDateString('nl-NL', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            return s.charAt(0).toUpperCase() + s.slice(1);
        },
        laatsteDag() {
            return this.items.length ? this.items[this.items.length - 1].datum : '';
        },
        add()            { this.items.push(leeg(this.laatsteDag() || startDag())); },
        addVolgendeDag() { this.items.push(leeg(volgendeDag(this.laatsteDag()))); },
        remove(i)        { this.items.splice(i, 1); },

        /** Verplaats onderdeel `from` naar positie `to` en neem zo nodig de dag van de buren over. */
        verplaats(from, to) {
            if (to === from) return;
            const [item] = this.items.splice(from, 1);
            this.items.splice(to, 0, item);
            const boven = this.items[to - 1], onder = this.items[to + 1];
            const buurDag = boven?.datum || onder?.datum;
            // Alleen van dag wisselen als het onderdeel echt tussen een andere dag terechtkomt.
            if (buurDag && item.datum !== buurDag && (!boven || !onder || boven.datum === onder.datum || item.datum !== onder.datum)) {
                item.datum = buurDag;
            }
        },
        move(i, delta) {
            const to = i + delta;
            if (to >= 0 && to < this.items.length) this.verplaats(i, to);
        },
        dragStart(e, i) {
            this.dragFrom = i;
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', String(i)); // nodig voor Firefox
        },
        dragOver(e, i) {
            if (this.dragFrom === null) return;
            const r = e.currentTarget.getBoundingClientRect();
            this.overIndex = i;
            this.overAfter = e.clientY > r.top + r.height / 2;
        },
        drop() {
            if (this.dragFrom !== null && this.overIndex !== null) {
                let to = this.overIndex + (this.overAfter ? 1 : 0);
                if (to > this.dragFrom) to--;
                this.verplaats(this.dragFrom, to);
            }
            this.dragEnd();
        },
        dragEnd() {
            this.dragFrom = this.overIndex = this.handleActief = null;
            this.overAfter = false;
        },
        totalFormatted() {
            return this.euro(this.items.reduce((s, p) => s + this.regelTotaal(p), 0));
        },
    };
}
function taskForm() {
    return {
        tasks: @json($initialTasks),
        users: @json($users->map(fn($u) => ['id' => $u->id, 'name' => $u->name])),
        add()     { this.tasks.push({ description: '', assigned_to: '', status: 'open', due_date: '' }); },
        remove(i) { this.tasks.splice(i, 1); },
    };
}
function costForm() {
    return {
        costs: @json($initialCosts),
        add()     { this.costs.push({ description: '', amount: '', category: '', paid_by: '', paid_at: '' }); },
        remove(i) { this.costs.splice(i, 1); },
        totalFormatted() {
            const t = this.costs.reduce((s, c) => s + (parseFloat(c.amount) || 0), 0);
            return t.toFixed(2).replace('.', ',');
        },
    };
}
</script>
