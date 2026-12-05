{{-- The head of a list's box, as the drawing's: what the list is (or, for files, the folder's path), then how many it
     holds of how many it may, in small gray print. Its buttons stand at the head's other end. --}}
<span class="lv-files-head">
    <span>{{ $title }}</span>
    @if (filled($count ?? null))
        <span class="lv-count">{{ $count }}</span>
    @endif
</span>
