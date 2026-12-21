@extends('layouts.app')
@section('title', $artikel->naam . ' bewerken — BABB Portaal')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3">
        <a href="{{ route('kleding.index') }}" class="text-gray-400 hover:text-gray-700 text-sm">&larr; Kleding</a>
        <h1 class="text-2xl font-bold text-gray-900">{{ $artikel->naam }}</h1>
    </div>
    <form method="POST" action="{{ route('kleding.destroy', $artikel) }}"
          onsubmit="return confirm('Artikel en de voorraad ervan verwijderen?')">
        @csrf @method('DELETE')
        <button type="submit" class="border border-red-300 hover:bg-red-50 text-red-600 text-sm font-medium px-4 py-2 rounded-lg">
            Verwijderen
        </button>
    </form>
</div>

<form method="POST" action="{{ route('kleding.update', $artikel) }}">
    @csrf @method('PUT')
    @include('kleding._form')
    <div class="flex gap-3">
        <button type="submit" class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-5 py-2 rounded-lg">Opslaan</button>
        <a href="{{ route('kleding.index') }}" class="text-sm text-gray-500 px-3 py-2 hover:text-gray-800">Annuleren</a>
    </div>
</form>
@endsection
