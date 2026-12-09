<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Member;
use App\Services\InvoiceService;
use App\Support\Seizoen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MembershipBillingController extends Controller
{
    public function __construct(private readonly InvoiceService $invoiceService) {}

    public function index(Request $request): View
    {
        $seizoen = Seizoen::huidig();

        $members = Member::with(['membershipType.prijzen', 'extraLeden'])
            ->where('status', 'active')
            ->whereNull('hoofdlid_id')
            ->whereNotNull('membership_type_id')
            ->whereHas('membershipType', fn ($q) => $q->where('is_active', true))
            ->orderBy('last_name')
            ->get()
            ->map(function (Member $member) use ($seizoen) {
                // Heeft dit lid in het huidige seizoen al een factuur?
                $member->already_invoiced = Invoice::where('member_id', $member->id)
                    ->whereBetween('issue_date', Seizoen::periode($seizoen))
                    ->whereIn('status', ['draft', 'sent', 'paid'])
                    ->exists();

                // Prijs na eventuele tijdelijke korting (excl. btw, op basis van vandaag)
                $price    = $member->membershipType->prijsVoorJaar($seizoen);
                $member->jaar_prijs = $price;
                $discount = $member->discountItemsFor([['quantity' => 1, 'unit_price' => $price, 'tax_rate' => 21]]);
                $member->net_price = $price + array_sum(array_column($discount, 'unit_price'));

                return $member;
            });

        $issueDate = $request->old('issue_date', now()->format('Y-m-d'));
        $dueDate   = $request->old('due_date', now()->addDays(30)->format('Y-m-d'));

        return view('membership_billing.index', compact('members', 'issueDate', 'dueDate', 'seizoen'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'member_ids'   => 'required|array|min:1',
            'member_ids.*' => 'exists:members,id',
            'issue_date'   => 'required|date',
            'due_date'     => 'required|date|after_or_equal:issue_date',
        ]);

        $members = Member::with(['membershipType.prijzen', 'extraLeden'])
            ->whereIn('id', $request->member_ids)
            ->whereNull('hoofdlid_id')
            ->where('status', 'active')
            ->whereNotNull('membership_type_id')
            ->get();

        $created = 0;

        // Het seizoen volgt uit de factuurdatum (1 sep t/m 31 aug)
        $seizoen = Seizoen::vanDatum($request->issue_date);
        $label   = 'seizoen '.Seizoen::label($seizoen);

        foreach ($members as $member) {
            $type = $member->membershipType;

            // Extra leden op het abonnement als regel (zonder bedrag) op de factuur
            $extraRegels = $member->extraLeden
                ->where('status', 'active')
                ->map(fn (Member $extra) => [
                    'product_id'  => null,
                    'description' => "Extra lid: {$extra->full_name}",
                    'quantity'    => 1,
                    'unit_price'  => 0,
                    'tax_rate'    => 21,
                ])
                ->values()
                ->all();

            $this->invoiceService->create([
                'apply_discount' => true,
                'member_id'  => $member->id,
                'issue_date' => $request->issue_date,
                'due_date'   => $request->due_date,
                'notes'      => "Lidmaatschapsfactuur {$type->name} — {$label}",
                'items'      => [
                    [
                        'product_id'  => null,
                        'description' => "Lidmaatschap {$type->name} {$label}",
                        'quantity'    => 1,
                        'unit_price'  => $type->prijsVoorJaar($seizoen),
                        'tax_rate'    => 21,
                    ],
                    ...$extraRegels,
                ],
            ]);

            $created++;
        }

        return redirect()->route('invoices.index')
            ->with('success', "{$created} lidmaatschapsfactuur(en) aangemaakt.");
    }
}
