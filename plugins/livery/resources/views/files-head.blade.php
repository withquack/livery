{{-- The head of a file list or of an open file, as the drawing's: the path in Plex Mono from the server's own top
     folder, "/", each folder in it a way back up to that folder, then, for a folder, how many items it holds, and for
     an open file, "Edited" while it has changes not yet saved. The path is written without spaces between its steps,
     so it reads as one. --}}
@php
    $steps = [['/', $url('/')]];
    foreach ($parts as $i => $part) {
        $steps[] = [$part . '/', $url(implode('/', array_slice($parts, 0, $i + 1)))];
    }
@endphp
<span class="lv-files-head">
    <span class="lv-path lv-mono">@foreach ($steps as [$words, $href])<a href="{{ $href }}">{{ $words }}</a>@endforeach{!! isset($file) ? '<span>' . e($file) . '</span>' : '' !!}</span>
    {{-- A folder's count comes once its list has loaded; until then its room is kept, so the search beside it does not
         move over when it comes. --}}
    @if ($count !== null)
        <span class="lv-count lv-items">{{ $count }} {{ $count === 1 ? 'item' : 'items' }}</span>
    @elseif (!isset($file))
        <span class="lv-count lv-items" aria-hidden="true">&nbsp;</span>
    @endif
    @if ($edited ?? false)
        <span
            class="lv-count"
            x-data="{ saved: null }"
            x-init="$nextTick(() => (saved = $wire.data?.editor ?? null))"
            x-on:livery-saved.window="saved = $wire.data?.editor ?? null"
            x-show="saved !== null && ($wire.data?.editor ?? null) !== saved"
            x-cloak
        >Edited</span>
    @endif
</span>
