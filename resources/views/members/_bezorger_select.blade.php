@php $bezorgerId = $bezorgers->get($member->id)?->user_id; @endphp
@if (\App\Services\AclService::allowed('members.manage'))
<form method="POST" action="{{ route('members.bezorger', $member) }}" class="print:hidden">
    @csrf @method('PATCH')
    <select name="user_id" onchange="this.form.submit()" title="Bezorger kiezen"
            class="text-sm bg-transparent border border-transparent hover:border-gray-300 rounded-lg px-1 py-0.5 cursor-pointer focus:outline-none focus:ring-2 focus:ring-bb-green-600 {{ $bezorgerId ? 'text-gray-800' : 'text-gray-400' }}">
        <option value="">— Kies —</option>
        @foreach ($bestuursleden as $user)
            <option value="{{ $user->id }}" @selected($bezorgerId === $user->id)>{{ $user->name }}</option>
        @endforeach
        @if ($bezorgerId && ! $bestuursleden->contains('id', $bezorgerId))
            <option value="{{ $bezorgerId }}" selected>{{ $bezorgers->get($member->id)->user?->name }}</option>
        @endif
    </select>
</form>
<span class="hidden print:inline">{{ $bezorgers->get($member->id)?->user?->name }}</span>
@else
    <span class="text-sm text-gray-700">{{ $bezorgers->get($member->id)?->user?->name ?? '—' }}</span>
@endif
