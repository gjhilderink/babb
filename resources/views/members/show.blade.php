@extends('layouts.app')
@section('title', $member->full_name . ' - BABB Portaal')

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ route('members.index') }}" class="text-gray-400 hover:text-gray-700 text-sm">&larr; Leden</a>
        <h1 class="text-2xl font-bold text-gray-900">{{ $member->full_name }}</h1>
        @if ($member->vervanger_naam)<span class="text-sm text-gray-500">Vervanger: {{ $member->vervanger_naam }}</span>@endif
        <span class="px-2 py-0.5 rounded-full text-xs font-medium
            {{ $member->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
            {{ ucfirst($member->status) }}
        </span>
    </div>
    <div class="flex flex-wrap gap-2">
        @acl('invoices.create')
        <a href="{{ route('invoices.create', ['member_id' => $member->id]) }}"
           class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            + Nieuwe factuur
        </a>
        @endacl
        @acl('members.manage')
        <a href="{{ route('members.edit', $member) }}"
           class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            Bewerken
        </a>
        @endacl
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <h2 class="font-semibold text-gray-800 mb-4">Gegevens</h2>
            <dl class="grid grid-cols-2 gap-4 text-sm">
                <div><dt class="text-gray-500">E-mail</dt><dd class="font-medium">{{ $member->email }}</dd></div>
                @if ($member->factuur_email)
                <div><dt class="text-gray-500">Factuur e-mail</dt><dd class="font-medium">{{ $member->factuur_email }}</dd></div>
                @endif
                @if ($member->factuur_referentie)
                <div><dt class="text-gray-500">Factuurreferentie</dt><dd class="font-medium">{{ $member->factuur_referentie }}</dd></div>
                @endif
                @if ($member->vervanger_naam)
                <div><dt class="text-gray-500">Vervanger</dt><dd class="font-medium">{{ $member->vervanger_naam }}</dd></div>
                @endif
                <div><dt class="text-gray-500">Telefoon</dt><dd class="font-medium">{{ $member->phone ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Kledingmaat</dt><dd class="font-medium">{{ $member->kledingmaat ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Bedrijf</dt><dd class="font-medium">{{ $member->company_name ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Stad</dt><dd class="font-medium">{{ $member->city ?: '—' }}</dd></div>
                @if ($member->hoofdlid)
                <div><dt class="text-gray-500">Lidmaatschap</dt><dd class="font-medium">
                    Extra lid van <a href="{{ route('members.show', $member->hoofdlid) }}" class="text-bb-green-700 hover:underline">{{ $member->hoofdlid->naam_met_vervanger }}</a>
                    @if ($member->hoofdlid->membershipType)<span class="text-gray-500 font-normal">({{ $member->hoofdlid->membershipType->name }})</span>@endif
                </dd></div>
                @else
                <div><dt class="text-gray-500">Lidmaatschap</dt><dd class="font-medium">{{ $member->membershipType?->name ?: '—' }}</dd></div>
                @endif
                @if ($member->extraLeden->isNotEmpty())
                <div><dt class="text-gray-500">Extra lid op abonnement</dt><dd class="font-medium">
                    @foreach ($member->extraLeden as $extra)
                    <a href="{{ route('members.show', $extra) }}" class="text-bb-green-700 hover:underline">{{ $extra->naam_met_vervanger }}</a>@if (! $loop->last), @endif
                    @endforeach
                </dd></div>
                @endif
                <div><dt class="text-gray-500">Looptijd</dt><dd class="font-medium">
                    {{ $member->membership_start?->format('d-m-Y') ?: '—' }} t/m {{ $member->membership_end?->format('d-m-Y') ?: '—' }}
                </dd></div>
            </dl>
            @if ($member->hasDiscount())
            @php $kortingActief = $member->hasActiveDiscount(); @endphp
            <div class="mt-4 pt-4 border-t border-gray-100">
                <dt class="text-gray-500 text-sm mb-1 font-medium flex items-center gap-2">
                    Tijdelijke korting
                    <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $kortingActief ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                        {{ $kortingActief ? 'Actief' : 'Niet actief' }}
                    </span>
                </dt>
                <dd class="text-sm text-gray-700">
                    <span class="font-medium">{{ $member->korting_label }}</span> &mdash; {{ $member->korting_reden }}<br>
                    <span class="text-gray-500">
                        {{ $member->korting_vanaf ? 'vanaf '.$member->korting_vanaf->format('d-m-Y') : 'direct' }}
                        {{ $member->korting_tot ? 't/m '.$member->korting_tot->format('d-m-Y') : '(geen einddatum)' }}
                    </span>
                </dd>
            </div>
            @endif
            @if ($member->prive_adres || $member->prive_postcode || $member->prive_stad)
            <div class="mt-4 pt-4 border-t border-gray-100">
                <dt class="text-gray-500 text-sm mb-1 font-medium">Prive adres</dt>
                <dd class="text-sm text-gray-700">
                    {{ $member->prive_adres }}<br>
                    {{ $member->prive_postcode }} {{ $member->prive_stad }}
                </dd>
            </div>
            @endif
            @if ($member->notes)
            <div class="mt-4 pt-4 border-t border-gray-100">
                <dt class="text-gray-500 text-sm mb-1">Notities</dt>
                <dd class="text-sm text-gray-700">{{ $member->notes }}</dd>
            </div>
            @endif
        </div>

        @acl('invoices.view')
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
            <div class="px-5 py-4 border-b border-gray-100 flex justify-between items-center">
                <h2 class="font-semibold text-gray-800">Facturen</h2>
                @acl('invoices.create')
                <a href="{{ route('invoices.create', ['member_id' => $member->id]) }}" class="text-xs text-bb-green-600 hover:underline">+ Nieuwe factuur</a>
                @endacl
            </div>
            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Factuurnummer</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Datum</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Totaal</th>
                        <th class="px-4 py-3 text-left font-semibold text-gray-600">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($member->invoices as $invoice)
                    <tr>
                        <td class="px-4 py-3">
                            @acl('invoices.view')
                            <a href="{{ route('invoices.show', $invoice) }}" class="text-bb-green-700 hover:underline">{{ $invoice->invoice_number }}</a>
                            @else
                            <span class="text-gray-900">{{ $invoice->invoice_number }}</span>
                            @endacl
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $invoice->issue_date->format('d-m-Y') }}</td>
                        <td class="px-4 py-3 font-medium">&euro; {{ number_format($invoice->total, 2, ',', '.') }}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded-full text-xs font-medium
                                {{ $invoice->status === 'paid' ? 'bg-green-100 text-green-700' : '' }}
                                {{ $invoice->status === 'draft' ? 'bg-gray-100 text-gray-600' : '' }}
                                {{ $invoice->status === 'sent' ? 'bg-blue-100 text-blue-700' : '' }}">
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="px-4 py-4 text-center text-gray-400">Geen facturen.</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>
        @endacl
    </div>
</div>
@endsection
