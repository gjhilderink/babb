@extends('layouts.app')
@section('title', 'Afdracht sponsorcommissie – BABB Portaal')

@section('content')
<h1 class="text-2xl font-bold text-gray-900 mb-6">Afdracht sponsorcommissie</h1>

@if ($alleenDownloads)
<div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-8 max-w-2xl">
    <div class="px-5 py-3 border-b border-gray-100">
        <h2 class="font-semibold text-gray-800">Ledenlijsten per seizoen</h2>
        <p class="text-xs text-gray-500 mt-0.5">Een seizoen loopt van 1 september t/m 31 augustus.</p>
    </div>
    <table class="min-w-full divide-y divide-gray-100 text-sm">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-5 py-3 text-left font-semibold text-gray-600">Seizoen</th>
                <th class="px-5 py-3 text-right font-semibold text-gray-600">Download</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($overzicht as $rij)
            <tr class="hover:bg-gray-50">
                <td class="px-5 py-3 whitespace-nowrap">
                    <span class="font-medium text-gray-900">{{ $rij['jaar'] }}</span> <span class="text-xs text-gray-500">seizoen {{ \App\Support\Seizoen::label($rij['jaar']) }}</span>
                </td>
                <td class="px-5 py-3 text-right">
                    <a href="{{ route('lidmaatschap-afdrachten.leden-pdf', ['sponsorcommissie', $rij['jaar']]) }}"
                       class="inline-flex items-center gap-1 text-xs text-bb-green-600 hover:underline font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                        Leden (PDF)
                    </a>
                </td>
            </tr>
            @empty
            <tr><td colspan="2" class="px-5 py-6 text-center text-gray-400">Er zijn nog geen seizoenen vrijgegeven.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@else
@include('lidmaatschap_afdrachten._overzicht', ['soort' => 'sponsorcommissie'])
@endif
@endsection
