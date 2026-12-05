{{-- The account's support PIN on its Account page (Pages/Profile): hidden until Show is pressed, which makes one if the
     account has none in use, then in two groups of three, easier to copy by eye. --}}
@if ($pin)
    <span class="lv-pin lv-pin-own">{{ substr($pin, 0, 3) }} {{ substr($pin, 3) }}</span>
@else
    <x-filament::button color="gray" wire:click="showSupportPin">Show</x-filament::button>
@endif
