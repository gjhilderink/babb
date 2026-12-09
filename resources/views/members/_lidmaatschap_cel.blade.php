@if ($member->hoofdlid)
    <span class="text-sm text-gray-700 px-1">Extra lid van
        <a href="{{ route('members.show', $member->hoofdlid) }}" class="text-bb-green-700 hover:underline">{{ $member->hoofdlid->naam_met_vervanger }}</a>
    </span>
@else
    @include('members._membership_type_select')
    @foreach ($member->extraLeden as $extra)
        <div class="text-xs text-gray-500 px-1">+ <a href="{{ route('members.show', $extra) }}" class="hover:underline">{{ $extra->naam_met_vervanger }}</a></div>
    @endforeach
@endif
