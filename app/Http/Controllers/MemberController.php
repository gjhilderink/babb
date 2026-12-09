<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MembershipType;
use App\Models\RoutelijstBezorger;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $allowed = ['last_name', 'company_name', 'email', 'status', 'membership_start', 'membership_end', 'kledingmaat'];
        $sort    = in_array($request->sort, $allowed) ? $request->sort : 'last_name';
        $dir     = $request->dir === 'desc' ? 'desc' : 'asc';
        // Standaard alleen actieve leden; "alle" toont alle statussen
        $status  = $request->query('status', 'active');

        $members = Member::with(['membershipType', 'hoofdlid', 'extraLeden'])
            ->when($request->search, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('first_name', 'like', "%$s%")
                  ->orWhere('last_name', 'like', "%$s%")
                  ->orWhere('vervanger_naam', 'like', "%$s%")
                  ->orWhere('email', 'like', "%$s%")
                  ->orWhere('company_name', 'like', "%$s%");
            }))
            ->when(in_array($status, ['active', 'inactive', 'suspended'], true), fn ($q) => $q->where('status', $status))
            ->when($request->membership_type_id, fn ($q, $id) => $q->where(fn ($q) => $q
                ->where('membership_type_id', $id)
                ->orWhereHas('hoofdlid', fn ($h) => $h->where('membership_type_id', $id))))
            ->when($request->korting, fn ($q, $k) => match ($k) {
                'actief' => $q->withActiveDiscount(),
                'alle'   => $q->withDiscount(),
                'geen'   => $q->withoutDiscount(),
                default  => $q,
            })
            ->orderBy($sort, $dir)
            ->paginate(50)
            ->withQueryString();

        $membershipTypes = MembershipType::where('is_active', true)->orderBy('name')->get();

        return view('members.index', compact('members', 'membershipTypes', 'sort', 'dir', 'status'));
    }

    public function create(): View
    {
        $membershipTypes = MembershipType::where('is_active', true)->orderBy('name')->get();
        $hoofdleden      = $this->mogelijkeHoofdleden();

        return view('members.create', compact('membershipTypes', 'hoofdleden'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name'         => 'required|string|max:255',
            'last_name'          => 'required|string|max:255',
            'vervanger_naam'     => 'nullable|string|max:255',
            'email'              => 'required|email|unique:members,email',
            'factuur_email'      => 'nullable|email|max:255',
            'factuur_referentie' => 'nullable|string|max:255',
            'phone'              => 'nullable|string|max:30',
            'kledingmaat'        => 'nullable|in:'.implode(',', Member::KLEDINGMATEN),
            'company_name'       => 'nullable|string|max:255',
            'address'            => 'nullable|string|max:255',
            'postal_code'        => 'nullable|string|max:20',
            'city'               => 'nullable|string|max:255',
            'country'            => 'nullable|string|size:2',
            'membership_type_id' => 'nullable|exists:membership_types,id',
            'hoofdlid_id'        => ['nullable', $this->hoofdlidRegel()],
            'membership_start'   => 'nullable|date',
            'membership_end'     => 'nullable|date|after_or_equal:membership_start',
            'status'             => 'required|in:active,inactive,suspended',
            'notes'              => 'nullable|string',
            'prive_adres'        => 'nullable|string|max:255',
            'prive_postcode'     => 'nullable|string|max:20',
            'prive_stad'         => 'nullable|string|max:255',
            'korting_type'       => 'nullable|in:percentage,bedrag',
            'korting_waarde'     => 'nullable|required_with:korting_type|numeric|min:0.01'.($request->korting_type === 'percentage' ? '|max:100' : ''),
            'korting_reden'      => 'nullable|required_with:korting_type|string|max:200',
            'korting_vanaf'      => 'nullable|date',
            'korting_tot'        => 'nullable|date|after_or_equal:korting_vanaf',
        ]);

        Member::create($data);

        return redirect()->route('members.index')->with('success', 'Lid aangemaakt.');
    }

    public function show(Member $member): View
    {
        $member->load(['membershipType', 'hoofdlid.membershipType', 'extraLeden', 'invoices' => fn ($q) => $q->latest()->limit(10)]);

        return view('members.show', compact('member'));
    }

    public function edit(Member $member): View
    {
        $membershipTypes = MembershipType::where('is_active', true)->orderBy('name')->get();
        $hoofdleden      = $this->mogelijkeHoofdleden($member);

        return view('members.edit', compact('member', 'membershipTypes', 'hoofdleden'));
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'first_name'         => 'required|string|max:255',
            'last_name'          => 'required|string|max:255',
            'vervanger_naam'     => 'nullable|string|max:255',
            'email'              => 'required|email|unique:members,email,'.$member->id,
            'factuur_email'      => 'nullable|email|max:255',
            'factuur_referentie' => 'nullable|string|max:255',
            'phone'              => 'nullable|string|max:30',
            'kledingmaat'        => 'nullable|in:'.implode(',', Member::KLEDINGMATEN),
            'company_name'       => 'nullable|string|max:255',
            'address'            => 'nullable|string|max:255',
            'postal_code'        => 'nullable|string|max:20',
            'city'               => 'nullable|string|max:255',
            'country'            => 'nullable|string|size:2',
            'membership_type_id' => 'nullable|exists:membership_types,id',
            'hoofdlid_id'        => ['nullable', $this->hoofdlidRegel()],
            'membership_start'   => 'nullable|date',
            'membership_end'     => 'nullable|date|after_or_equal:membership_start',
            'status'             => 'required|in:active,inactive,suspended',
            'notes'              => 'nullable|string',
            'prive_adres'        => 'nullable|string|max:255',
            'prive_postcode'     => 'nullable|string|max:20',
            'prive_stad'         => 'nullable|string|max:255',
            'korting_type'       => 'nullable|in:percentage,bedrag',
            'korting_waarde'     => 'nullable|required_with:korting_type|numeric|min:0.01'.($request->korting_type === 'percentage' ? '|max:100' : ''),
            'korting_reden'      => 'nullable|required_with:korting_type|string|max:200',
            'korting_vanaf'      => 'nullable|date',
            'korting_tot'        => 'nullable|date|after_or_equal:korting_vanaf',
        ]);

        if (! empty($data['hoofdlid_id']) && $member->extraLeden()->exists()) {
            return back()->withInput()->withErrors(['hoofdlid_id' => 'Dit lid heeft zelf extra leden en kan daarom geen extra lid van een ander worden.']);
        }

        $member->update($data);

        return redirect()->route('members.show', $member)->with('success', 'Lid bijgewerkt.');
    }

    public function updateMembershipType(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'membership_type_id' => 'nullable|exists:membership_types,id',
        ]);

        $member->update(['membership_type_id' => $data['membership_type_id'] ?? null]);

        $name = $member->load('membershipType')->membershipType?->name ?? 'geen';

        return back()->with('success', "Abonnement van {$member->full_name} gewijzigd naar {$name}.");
    }

    public function updatePriveAdres(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'prive_adres'    => 'nullable|string|max:255',
            'prive_postcode' => 'nullable|string|max:20',
            'prive_stad'     => 'nullable|string|max:255',
        ]);

        $member->update($data);

        return back()->with('success', "Privéadres van {$member->full_name} bijgewerkt.");
    }

    public function updateKledingmaat(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'kledingmaat' => 'nullable|in:'.implode(',', Member::KLEDINGMATEN),
        ]);

        $member->update(['kledingmaat' => $data['kledingmaat'] ?? null]);

        return back()->with('success', "Kledingmaat van {$member->full_name} gewijzigd naar ".($member->kledingmaat ?? 'leeg').'.');
    }

    public function updateMembershipStart(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'membership_start' => 'nullable|date'.($member->membership_end ? '|before_or_equal:'.$member->membership_end->format('Y-m-d') : ''),
        ], [
            'membership_start.before_or_equal' => 'Lid sinds mag niet na de einddatum van het lidmaatschap liggen.',
        ]);

        $member->update(['membership_start' => $data['membership_start'] ?? null]);

        $datum = $member->membership_start?->format('d-m-Y') ?? 'leeg';

        return back()->with('success', "Lid sinds van {$member->full_name} gewijzigd naar {$datum}.");
    }

    public function destroy(Member $member): RedirectResponse
    {
        // Extra leden losmaken; zij houden geen abonnement over en worden niet meer gefactureerd
        $member->extraLeden()->update(['hoofdlid_id' => null]);
        $member->delete();

        return redirect()->route('members.index')->with('success', 'Lid verwijderd.');
    }

    /** Leden die hoofdlid kunnen zijn: zelf geen extra lid en (nog) geen extra lid, behalve het huidige. */
    private function mogelijkeHoofdleden(?Member $member = null)
    {
        return Member::whereNull('hoofdlid_id')
            ->when($member, fn ($q) => $q->whereKeyNot($member->id))
            ->where(fn ($q) => $q
                ->whereDoesntHave('extraLeden')
                ->when($member?->hoofdlid_id, fn ($q) => $q->orWhereKey($member->hoofdlid_id)))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /** Validatie hoofdlid: bestaat, is zelf geen extra lid, is niet het lid zelf en heeft nog geen ander extra lid. */
    private function hoofdlidRegel(): \Closure
    {
        $member = request()->route('member');

        return function (string $attribute, $value, \Closure $fail) use ($member) {
            $hoofdlid = Member::find($value);

            if (! $hoofdlid) {
                $fail('Het gekozen hoofdlid bestaat niet.');
            } elseif ($member && $hoofdlid->id === $member->id) {
                $fail('Een lid kan geen extra lid van zichzelf zijn.');
            } elseif ($hoofdlid->hoofdlid_id) {
                $fail("{$hoofdlid->full_name} is zelf een extra lid en kan geen hoofdlid zijn.");
            } elseif ($hoofdlid->extraLeden()->when($member, fn ($q) => $q->whereKeyNot($member->id))->exists()) {
                $fail("{$hoofdlid->full_name} heeft al een extra lid op het abonnement.");
            }
        };
    }

    /**
     * Routelijst voor het rondbrengen van de eindejaarsgeschenken: alle leden die vandaag actief zijn,
     * met hun privéadres of (als dat ontbreekt) hun zakelijke adres, gesorteerd op postcode.
     */
    public function routelijst(Request $request): View|StreamedResponse
    {
        $today = now()->toDateString();
        $jaar  = now()->year;

        $bezorgers     = RoutelijstBezorger::with('user')->where('jaar', $jaar)->get()->keyBy('member_id');
        $bestuursleden = $this->bestuursleden();
        $bezorger      = $request->query('bezorger');

        $members = Member::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('membership_start')->orWhereDate('membership_start', '<=', $today))
            ->where(fn ($q) => $q->whereNull('membership_end')->orWhereDate('membership_end', '>=', $today))
            ->get()
            ->sortBy(fn (Member $m) => [
                $m->bezorgadres ? 0 : 1,
                strtoupper(str_replace(' ', '', $m->bezorgadres['postcode'] ?? '')),
                mb_strtolower($m->bezorgadres['adres'] ?? ''),
                mb_strtolower($m->last_name),
            ])
            ->when($bezorger === 'geen', fn ($c) => $c->filter(fn (Member $m) => ! $bezorgers->has($m->id)))
            ->when(ctype_digit((string) $bezorger), fn ($c) => $c->filter(fn (Member $m) => $bezorgers->get($m->id)?->user_id === (int) $bezorger))
            ->values();

        if ($request->query('format') === 'csv') {
            return response()->stream(function () use ($members, $bezorgers) {
                $handle = fopen('php://output', 'w');
                fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
                fputcsv($handle, ['Naam', 'Bedrijf', 'Adres', 'Postcode', 'Plaats', 'Soort adres', 'Telefoon', 'Kledingmaat', 'Vervanger', 'Bezorger'], ';');
                foreach ($members as $m) {
                    $a = $m->bezorgadres;
                    fputcsv($handle, [
                        $m->full_name,
                        $m->company_name,
                        $a['adres'] ?? '',
                        $a['postcode'] ?? '',
                        $a['plaats'] ?? '',
                        $a['soort'] ?? 'Geen adres',
                        $m->phone,
                        $m->kledingmaat,
                        $m->vervanger_naam,
                        $bezorgers->get($m->id)?->user?->name,
                    ], ';');
                }
                fclose($handle);
            }, 200, [
                'Content-Type'        => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="routelijst-' . now()->format('Y-m-d') . '.csv"',
            ]);
        }

        return view('members.routelijst', compact('members', 'bezorgers', 'bestuursleden', 'bezorger', 'jaar'));
    }

    /** Bestuurslid toewijzen (of weghalen) dat dit jaar het eindejaarsgeschenk bij het lid bezorgt. */
    public function updateBezorger(Request $request, Member $member): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['nullable', \Illuminate\Validation\Rule::exists('users', 'id')->whereIn('role', ['admin', 'bestuur'])],
        ]);

        $jaar = now()->year;

        if (empty($data['user_id'])) {
            RoutelijstBezorger::where('member_id', $member->id)->where('jaar', $jaar)->delete();

            return back()->with('success', "Bezorger bij {$member->full_name} weggehaald.");
        }

        $toewijzing = RoutelijstBezorger::updateOrCreate(
            ['member_id' => $member->id, 'jaar' => $jaar],
            ['user_id' => $data['user_id']],
        );

        return back()->with('success', "{$toewijzing->user->name} bezorgt bij {$member->full_name}.");
    }

    /** Gebruikers die als bezorger gekozen kunnen worden: bestuur en beheerders. */
    private function bestuursleden()
    {
        return User::whereIn('role', ['admin', 'bestuur'])->orderBy('name')->get();
    }

    public function export(): StreamedResponse
    {
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="leden-' . now()->format('Y-m-d') . '.csv"',
        ];

        $columns = [
            'first_name', 'last_name', 'email', 'phone', 'company_name',
            'address', 'postal_code', 'city', 'country',
            'membership_type', 'membership_start', 'membership_end', 'status', 'notes', 'kledingmaat', 'vervanger_naam',
        ];

        return response()->stream(function () use ($columns) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
            fputcsv($handle, $columns, ';');

            Member::with('membershipType')->orderBy('last_name')->chunk(200, function ($members) use ($handle) {
                foreach ($members as $m) {
                    fputcsv($handle, [
                        $m->first_name,
                        $m->last_name,
                        $m->email,
                        $m->phone,
                        $m->company_name,
                        $m->address,
                        $m->postal_code,
                        $m->city,
                        $m->country,
                        $m->membershipType?->name,
                        $m->membership_start?->format('d-m-Y'),
                        $m->membership_end?->format('d-m-Y'),
                        $m->status,
                        $m->notes,
                        $m->kledingmaat,
                        $m->vervanger_naam,
                    ], ';');
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => 'required|file|mimes:csv,txt|max:2048',
        ]);

        $file = $request->file('csv_file');
        $handle = fopen($file->getRealPath(), 'r');

        // Strip optional BOM
        $bom = fread($handle, 3);
        if ($bom !== chr(0xEF) . chr(0xBB) . chr(0xBF)) {
            rewind($handle);
        }

        $header = fgetcsv($handle, 0, ';');
        if (!$header) {
            return back()->with('error', 'Ongeldig CSV-bestand.');
        }

        // Normalize header keys
        $header = array_map(fn ($h) => strtolower(trim($h)), $header);

        $membershipTypes = MembershipType::pluck('id', 'name');
        $imported = 0;
        $skipped  = 0;

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) !== count($header)) continue;
            $data = array_combine($header, $row);

            $email = trim($data['email'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $skipped++; continue; }

            $typeId = null;
            if (!empty($data['membership_type'])) {
                $typeId = $membershipTypes[$data['membership_type']] ?? null;
            }

            $parseDate = function (?string $v): ?string {
                if (!$v) return null;
                // Accept d-m-Y or Y-m-d
                foreach (['d-m-Y', 'Y-m-d'] as $fmt) {
                    $d = \DateTime::createFromFormat($fmt, trim($v));
                    if ($d) return $d->format('Y-m-d');
                }
                return null;
            };

            $status = in_array(trim($data['status'] ?? ''), ['active', 'inactive', 'suspended'])
                ? trim($data['status'])
                : 'active';

            $values = [
                'first_name'         => trim($data['first_name']   ?? ''),
                'last_name'          => trim($data['last_name']    ?? ''),
                'phone'              => trim($data['phone']        ?? '') ?: null,
                'company_name'       => trim($data['company_name'] ?? '') ?: null,
                'address'            => trim($data['address']      ?? '') ?: null,
                'postal_code'        => trim($data['postal_code']  ?? '') ?: null,
                'city'               => trim($data['city']         ?? '') ?: null,
                'country'            => strtoupper(trim($data['country'] ?? '')) ?: null,
                'membership_type_id' => $typeId,
                'membership_start'   => $parseDate($data['membership_start'] ?? null),
                'membership_end'     => $parseDate($data['membership_end']   ?? null),
                'status'             => $status,
                'notes'              => trim($data['notes'] ?? '') ?: null,
            ];

            // Kledingmaat alleen bijwerken als de kolom in het bestand staat
            if (array_key_exists('kledingmaat', $data)) {
                $maat = strtoupper(trim($data['kledingmaat']));
                $values['kledingmaat'] = in_array($maat, Member::KLEDINGMATEN, true) ? $maat : null;
            }

            // Vervanger alleen bijwerken als de kolom in het bestand staat
            if (array_key_exists('vervanger_naam', $data)) {
                $values['vervanger_naam'] = trim($data['vervanger_naam']) ?: null;
            }

            Member::updateOrCreate(['email' => $email], $values);
            $imported++;
        }

        fclose($handle);

        return back()->with('success', "{$imported} leden geimporteerd" . ($skipped ? ", {$skipped} overgeslagen (ongeldig e-mailadres)." : '.'));
    }
}
