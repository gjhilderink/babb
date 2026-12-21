@extends('layouts.app')
@section('title', 'Nieuw kledingartikel — BABB Portaal')

@section('content')
<div class="mb-6 flex items-center gap-3">
    <a href="{{ route('kleding.index') }}" class="text-gray-400 hover:text-gray-700 text-sm">&larr; Kleding</a>
    <h1 class="text-2xl font-bold text-gray-900">Nieuw kledingartikel</h1>
</div>

<form method="POST" action="{{ route('kleding.store') }}">
    @csrf
    @include('kleding._form')
    <div class="flex gap-3">
        <button type="submit" class="bg-bb-green-600 hover:bg-bb-green-700 text-white text-sm font-medium px-5 py-2 rounded-lg">Opslaan</button>
        <a href="{{ route('kleding.index') }}" class="text-sm text-gray-500 px-3 py-2 hover:text-gray-800">Annuleren</a>
    </div>
</form>
@endsection
