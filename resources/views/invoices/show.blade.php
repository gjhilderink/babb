@extends('layouts.app')
@section('title', $invoice->invoice_number . ' &mdash; BABB Portaal')

@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ route('invoices.index') }}" class="text-gray-400 hover:text-gray-700 text-sm">&larr; Facturen</a>
        <h1 class="text-2xl font-bold text-gray-900">{{ $invoice->invoice_number }}</h1>
        <span class="px-2 py-0.5 rounded-full text-xs font-medium
            {{ $invoice->status === 'paid' ? 'bg-green-100 text-green-700' : '' }}
            {{ $invoice->status === 'draft' ? 'bg-gray-100 text-gray-600' : '' }}
            {{ $invoice->status === 'sent' ? 'bg-blue-100 text-blue-700' : '' }}
            {{ $invoice->status === 'overdue' ? 'bg-red-100 text-red-700' : '' }}">
            {{ ['draft'=>'Concept','sent'=>'Verstuurd','paid'=>'Betaald','overdue'=>'Verlopen','cancelled'=>'Geannuleerd'][$invoice->status] ?? $invoice->status }}
        </span>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('invoices.pdf', $invoice) }}"
           class="border border-gray-400 hover:bg-gray-100 text-gray-700 text-sm font-medium px-4 py-2 rounded-lg">
            PDF
        </a>
        @if (\App\Services\AclService::allowed('invoices.edit') && $invoice->status !== 'cancelled')
            {{-- Verzenden: adres is aan te passen, bijv. naar een later toegevoegd administratie-adres --}}
            <div class="relative" x-data="{ open: @js($errors->has('naar')) }" @keydown.escape="open = false">
                <button type="button" @click="open = !open"
                        class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
                    {{ $invoice->sent_at ? 'Opnieuw verzenden' : 'Verzenden per e-mail' }}
                </button>
                <form x-show="open" x-cloak style="display: none" @click.outside="open = false"
                      method="POST" action="{{ route('invoices.send', $invoice) }}"
                      class="absolute right-0 mt-2 z-30 w-80 bg-white border border-gray-200 rounded-xl shadow-lg p-4 space-y-3">
                    @csrf
                    @if ($invoice->sent_at)
                    <p class="text-xs text-gray-500">
                        Eerder gemaild op {{ $invoice->sent_at->format('d-m-Y H:i') }} naar <span class="font-medium text-gray-700 break-all">{{ $invoice->sent_to }}</span>.
                    </p>
                    @endif
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Verzenden naar</label>
                        <input type="email" name="naar" required value="{{ old('naar', $invoice->ontvangerEmail()) }}"
                               placeholder="naam@bedrijf.nl"
                               class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
                        @error('naar')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
                        <p class="text-xs text-gray-400 mt-1">Standaard het factuur-e-mailadres van het lid.</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="open = false" class="text-sm text-gray-500 hover:text-gray-800 px-3 py-2">Annuleren</button>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-medium px-4 py-2 rounded-lg">Verzenden</button>
                    </div>
                </form>
            </div>
        @endif
        @if ($invoice->status === 'draft' && \App\Services\AclService::allowed('invoices.edit'))
        @if(auth()->user()->isAdmin())
        <form method="POST" action="{{ route('invoices.mark-sent', $invoice) }}" class="inline">
            @csrf @method('PATCH')
            <button class="border border-blue-500 bg-blue-50 hover:bg-blue-100 text-blue-700 text-sm font-medium px-4 py-2 rounded-lg">
                Markeer als verstuurd
            </button>
        </form>
        @endif
        <a href="{{ route('invoices.edit', $invoice) }}"
           class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
            Bewerken
        </a>
        @endif
        @if ($invoice->status !== 'paid' && \App\Services\AclService::allowed('invoices.delete'))
        <form method="POST" action="{{ route('invoices.destroy', $invoice) }}" class="inline"
              onsubmit="return confirm('Factuur {{ $invoice->invoice_number }} verwijderen? Dit kan niet ongedaan worden gemaakt.')">
            @csrf @method('DELETE')
            <button type="submit" class="border border-bb-red-600 text-bb-red-600 hover:bg-bb-red-600 hover:text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors">
                Verwijderen
            </button>
        </form>
        @endif
        @if (in_array($invoice->status, ['sent', 'overdue']) && \App\Services\AclService::allowed('invoices.edit'))
        <form method="POST" action="{{ route('invoices.mark-paid', $invoice) }}" class="inline">
            @csrf @method('PATCH')
            <button class="bg-green-600 hover:bg-green-700 text-white text-sm font-medium px-4 py-2 rounded-lg">
                Markeer als betaald
            </button>
        </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm mb-6">
                <div>
                    <dt class="text-gray-500 mb-1">Lid</dt>
                    <dd>@acl('members.view')<a href="{{ route('members.show', $invoice->member) }}" class="font-medium text-bb-green-700 hover:underline">{{ $invoice->member->naam_met_vervanger }}</a>@else<span class="font-medium text-bb-green-700">{{ $invoice->member->naam_met_vervanger }}</span>@endacl</dd>
                    @if ($invoice->member->company_name)
                        <dd class="text-gray-500 text-xs">{{ $invoice->member->company_name }}</dd>
                    @endif
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Factuurdatum</dt>
                    <dd class="font-medium">{{ $invoice->issue_date->format('d-m-Y') }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 mb-1">Vervaldatum</dt>
                    <dd class="font-medium {{ $invoice->isOverdue() ? 'text-red-600' : '' }}">{{ $invoice->due_date->format('d-m-Y') }}</dd>
                </div>
                @if ($invoice->referentie)
                <div>
                    <dt class="text-gray-500 mb-1">Referentie</dt>
                    <dd class="font-medium">{{ $invoice->referentie }}</dd>
                </div>
                @endif
                @if ($invoice->paid_at)
                <div>
                    <dt class="text-gray-500 mb-1">Betaald op</dt>
                    <dd class="font-medium text-green-700">{{ $invoice->paid_at->format('d-m-Y') }}</dd>
                </div>
                @endif
            </dl>

            <div class="overflow-x-auto"><table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-3 py-2 text-left font-semibold text-gray-600">Omschrijving</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-600">Aantal</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-600">Stukprijs</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-600">BTW</th>
                        <th class="px-3 py-2 text-right font-semibold text-gray-600">Totaal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($invoice->items as $item)
                    <tr>
                        <td class="px-3 py-3">
                            {{ $item->description }}
                            @if ($item->product)
                                <span class="text-gray-400 text-xs ml-1">({{ $item->product->name }})</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-right">{{ number_format($item->quantity, 2, ',', '.') }}</td>
                        <td class="px-3 py-3 text-right">&euro; {{ number_format($item->unit_price, 2, ',', '.') }}</td>
                        <td class="px-3 py-3 text-right text-gray-500">{{ $item->tax_rate }}%</td>
                        <td class="px-3 py-3 text-right font-medium">&euro; {{ number_format($item->line_total + $item->tax_amount, 2, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-gray-200">
                    <tr>
                        <td colspan="4" class="px-3 py-2 text-right text-gray-500 text-sm">Subtotaal</td>
                        <td class="px-3 py-2 text-right font-medium">&euro; {{ number_format($invoice->subtotal, 2, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td colspan="4" class="px-3 py-2 text-right text-gray-500 text-sm">BTW</td>
                        <td class="px-3 py-2 text-right font-medium">&euro; {{ number_format($invoice->tax_amount, 2, ',', '.') }}</td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td colspan="4" class="px-3 py-3 text-right font-bold text-gray-900">Totaal</td>
                        <td class="px-3 py-3 text-right font-bold text-lg">&euro; {{ number_format($invoice->total, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table></div>@if ($invoice->notes)
            <div class="mt-4 pt-4 border-t border-gray-100 text-sm text-gray-600">
                <span class="font-medium text-gray-700">Notities:</span> {{ $invoice->notes }}
            </div>
            @endif
        </div>
    </div>
</div>
@endsection



