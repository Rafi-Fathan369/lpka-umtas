<div class="flex gap-2">
@foreach(['Naik' => -1, 'Turun' => 1] as $direction => $offset)
    @php
        $target = $index + $offset;
        $ordered = $ids;
        $validMove = $target >= 0 && $target < count($ids);
        if ($validMove) { [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]]; }
    @endphp
    <form method="POST" action="{{ $action }}">@csrf @method('PUT')
        @foreach($ordered as $id)<input type="hidden" name="ordered_ids[]" value="{{ $id }}">@endforeach
        <button type="submit" @disabled(!$validMove) aria-label="{{ $direction }}: {{ $label }}" class="rounded-md border border-zinc-300 px-3 py-1 text-xs disabled:opacity-40">{{ $direction }}</button>
    </form>
@endforeach
</div>
