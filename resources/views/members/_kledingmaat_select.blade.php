<fieldset class="contents" @disabled(! \App\Services\AclService::allowed('members.manage'))><form method="POST" action="{{ route('members.kledingmaat', $member) }}" class="inline">
    @csrf @method('PATCH')
    <select name="kledingmaat" onchange="this.form.submit()" title="Kledingmaat wijzigen"
            class="text-sm text-gray-700 bg-transparent border border-transparent hover:border-gray-300 rounded-lg px-1 py-0.5 cursor-pointer focus:outline-none focus:ring-2 focus:ring-bb-green-600">
        <option value="" @selected(! $member->kledingmaat)>—</option>
        @foreach (\App\Models\Member::KLEDINGMATEN as $maat)
            <option value="{{ $maat }}" @selected($member->kledingmaat === $maat)>{{ $maat }}</option>
        @endforeach
    </select>
</form></fieldset>
