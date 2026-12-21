<?php

namespace App\Http\Controllers;

use App\Mail\DeclaratieMail;
use App\Models\Event;
use App\Models\EventCost;
use App\Models\EventProgrammaItem;
use App\Models\EventTask;
use App\Models\Setting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $archiefStatussen = ['afgerond', 'geannuleerd'];
        $archief = $request->boolean('archief');

        $events = Event::withCount('tasks')
            ->with('costs')
            ->when(
                $request->status,
                fn ($q, $s) => $q->where('status', $s),
                fn ($q) => $archief
                    ? $q->whereIn('status', $archiefStatussen)
                    : $q->whereNotIn('status', $archiefStatussen)
            )
            ->when($request->search, fn ($q, $s) => $q->where('title', 'like', "%$s%"))
            ->orderBy('event_date', $archief ? 'desc' : 'asc')
            ->paginate(25)
            ->withQueryString();

        $archiefCount = Event::whereIn('status', $archiefStatussen)->count();

        return view('events.index', compact('events', 'archief', 'archiefCount'));
    }

    public function create(): View
    {
        $users = User::orderBy('name')->get();
        return view('events.create', compact('users'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateEvent($request);

        $event = Event::create($data);

        $this->syncTasks($event, $request->input('tasks', []));
        $this->syncCosts($event, $request->input('costs', []));
        $this->syncProgramma($event, $request->input('programma', []));

        return redirect()->route('events.show', $event)->with('success', 'Evenement aangemaakt.');
    }

    public function show(Event $event): View
    {
        $event->load(['tasks', 'costs', 'programma']);

        return view('events.show', compact('event'));
    }

    public function edit(Event $event): View
    {
        $event->load(['tasks', 'costs', 'programma']);
        $users = User::orderBy('name')->get();

        return view('events.edit', compact('event', 'users'));
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $data = $this->validateEvent($request);

        $event->update($data);

        $event->tasks()->delete();
        // Delete only costs whose receipt we are not keeping
        $event->costs()->delete();
        $this->syncTasks($event, $request->input('tasks', []));
        $event->programma()->delete();
        $this->syncCosts($event, $request->input('costs', []));
        $this->syncProgramma($event, $request->input('programma', []));

        return redirect()->route('events.show', $event)->with('success', 'Evenement bijgewerkt.');
    }

    public function uploadReceipt(Request $request, EventCost $cost): RedirectResponse
    {
        $request->validate(['receipt' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240']);

        // Delete old file if present
        if ($cost->receipt_path && file_exists(public_path($cost->receipt_path))) {
            unlink(public_path($cost->receipt_path));
        }

        $file = $request->file('receipt');
        $dir  = 'uploads/events/receipts';
        $name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());

        if (!is_dir(public_path($dir))) {
            mkdir(public_path($dir), 0775, true);
        }
        $file->move(public_path($dir), $name);

        $cost->update(['receipt_path' => "{$dir}/{$name}"]);

        return back()->with('success', 'Bijlage opgeslagen.');
    }

    public function deleteReceipt(EventCost $cost): RedirectResponse
    {
        if ($cost->receipt_path && file_exists(public_path($cost->receipt_path))) {
            unlink(public_path($cost->receipt_path));
        }

        $cost->update(['receipt_path' => null]);

        return back()->with('success', 'Bijlage verwijderd.');
    }

    public function mailDeclaratie(Event $event): RedirectResponse
    {
        $event->load('costs');

        $hasReceipts = $event->costs->filter(fn ($c) => $c->receipt_path)->isNotEmpty();
        if (!$hasReceipts) {
            return back()->with('error', 'Er zijn geen bijlagen om te versturen.');
        }

        Mail::to('visionair.babb@mailtobasecone.com')->send(new DeclaratieMail($event));

        return back()->with('success', 'Declaratie verstuurd naar visionair.babb@mailtobasecone.com');
    }

    /** Programma als PDF, inline geopend zodat het direct af te drukken is. Met ?kosten=1 inclusief kosten. */
    public function programmaPdf(Request $request, Event $event): Response
    {
        $event->load(['programma', 'tasks', 'costs']);
        $metKosten = $request->boolean('kosten');

        $pdf = Pdf::loadView('events.programma_pdf', [
            'event'           => $event,
            'programmaPerDag' => $event->programma->groupBy(fn ($p) => $p->datum->format('Y-m-d')),
            'metKosten'       => $metKosten,
            'openTaken'       => $event->tasks->whereIn('status', ['open', 'bezig'])->values(),
            'logo'            => $this->logoBase64(),
        ])->setPaper('a4');

        return $pdf->stream('programma-'.Str::slug($event->title).'.pdf');
    }

    /**
     * Logo als data-URI voor dompdf: het factuurlogo (bedoeld voor PDF's),
     * anders het portaallogo. Null als er geen logo is ingesteld.
     */
    private function logoBase64(): ?string
    {
        foreach (['invoice_logo', 'logo'] as $sleutel) {
            $pad = Setting::get($sleutel);
            if ($pad && is_file(public_path($pad))) {
                $volledig = public_path($pad);

                return 'data:'.mime_content_type($volledig).';base64,'.base64_encode(file_get_contents($volledig));
            }
        }

        return null;
    }

    /** Nieuwe volgorde (en eventueel dag) van programma-onderdelen, na slepen op de detailpagina. */
    public function updateProgrammaVolgorde(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'items'         => 'required|array',
            'items.*.id'    => 'required|integer',
            'items.*.datum' => 'required|date',
        ]);

        DB::transaction(function () use ($data, $event) {
            foreach (array_values($data['items']) as $volgorde => $item) {
                // Filter op event_id: onderdelen van een ander evenement worden genegeerd.
                EventProgrammaItem::whereKey($item['id'])
                    ->where('event_id', $event->id)
                    ->update(['volgorde' => $volgorde, 'datum' => $item['datum']]);
            }
        });

        return response()->json(['ok' => true]);
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()->route('events.index')->with('success', 'Evenement verwijderd.');
    }

    public function updateTaskStatus(Request $request, EventTask $task): RedirectResponse
    {
        $request->validate(['status' => 'required|in:open,bezig,gereed']);

        $task->update(['status' => $request->status]);

        return back()->with('success', 'Taakstatus bijgewerkt.');
    }

    public function updateTaskPriority(Request $request, EventTask $task): RedirectResponse
    {
        $request->validate(['priority' => 'required|in:laag,normaal,hoog']);

        $task->update(['priority' => $request->priority]);

        return back()->with('success', 'Prioriteit bijgewerkt.');
    }

    private function validateEvent(Request $request): array
    {
        $request->validate([
            'programma'               => 'nullable|array',
            'programma.*.datum'       => 'nullable|date',
            'programma.*.start_tijd'  => 'nullable|date_format:H:i',
            'programma.*.eind_tijd'   => 'nullable|date_format:H:i',
            'programma.*.onderdeel'   => 'nullable|string|max:255',
            'programma.*.locatie'     => 'nullable|string|max:255',
            'programma.*.toelichting' => 'nullable|string',
            'programma.*.kosten'      => 'nullable|numeric|min:0',
            'programma.*.kosten_type' => 'nullable|in:eenmalig,per_deelnemer',
        ], [
            'programma.*.start_tijd.date_format' => 'Programma: begintijd moet als UU:MM worden ingevuld.',
            'programma.*.eind_tijd.date_format'  => 'Programma: eindtijd moet als UU:MM worden ingevuld.',
            'programma.*.kosten.numeric'         => 'Programma: kosten moeten een bedrag zijn.',
        ]);

        return $request->validate([
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string',
            'event_date'    => 'required|date',
            'event_end'     => 'nullable|date|after_or_equal:event_date',
            'location'      => 'nullable|string|max:255',
            'status'        => 'required|in:concept,bevestigd,afgerond,geannuleerd',
            'max_attendees' => 'nullable|integer|min:1',
            'aantal_deelnemers' => 'nullable|integer|min:0',
            'budget'        => 'nullable|numeric|min:0',
            'notes'         => 'nullable|string',
        ]);
    }

    private function syncTasks(Event $event, array $tasks): void
    {
        foreach ($tasks as $task) {
            if (empty(trim($task['description'] ?? ''))) {
                continue;
            }
            EventTask::create([
                'event_id'    => $event->id,
                'description' => $task['description'],
                'assigned_to' => $task['assigned_to'] ?? null,
                'status'      => $task['status'] ?? 'open',
                'due_date'    => $task['due_date'] ?: null,
            ]);
        }
    }

    private function syncProgramma(Event $event, array $items): void
    {
        $volgorde = 0;
        foreach ($items as $item) {
            if (empty(trim($item['onderdeel'] ?? ''))) {
                continue;
            }
            EventProgrammaItem::create([
                'event_id'    => $event->id,
                // Zonder dag valt het onderdeel op de startdag van het evenement.
                'datum'       => ($item['datum'] ?? '') ?: $event->event_date->toDateString(),
                'start_tijd'  => ($item['start_tijd'] ?? '') ?: null,
                'eind_tijd'   => ($item['eind_tijd'] ?? '') ?: null,
                'onderdeel'   => $item['onderdeel'],
                'locatie'     => ($item['locatie'] ?? '') ?: null,
                'toelichting' => ($item['toelichting'] ?? '') ?: null,
                'kosten'      => is_numeric($item['kosten'] ?? '') ? $item['kosten'] : null,
                'kosten_type' => ($item['kosten_type'] ?? '') === 'per_deelnemer' ? 'per_deelnemer' : 'eenmalig',
                'volgorde'    => $volgorde++,
            ]);
        }
    }

    private function syncCosts(Event $event, array $costs): void
    {
        foreach ($costs as $cost) {
            if (empty(trim($cost['description'] ?? '')) || !is_numeric($cost['amount'] ?? '')) {
                continue;
            }
            EventCost::create([
                'event_id'     => $event->id,
                'description'  => $cost['description'],
                'amount'       => $cost['amount'],
                'category'     => $cost['category'] ?? null,
                'paid_by'      => $cost['paid_by'] ?? null,
                'paid_at'      => $cost['paid_at'] ?: null,
                'receipt_path' => $cost['receipt_path'] ?: null,
            ]);
        }
    }
}
