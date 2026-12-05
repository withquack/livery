{{-- The admin dashboard (Widgets/NeedsYou.php): one list, as Health's, of what needs an admin, each row what is wrong and
     the way to the page that puts it right. With nothing in it, it says so in one line. --}}
<x-filament-widgets::widget>
    <section class="lv-health" aria-labelledby="lv-needs-title">
        <div class="lv-health-top">
            <header class="lv-health-head">
                <h2 id="lv-needs-title">{{ $needs ? 'Needs you' : 'Nothing needs you' }}</h2>
                @if ($needs)
                    <span class="lv-count">{{ count($needs) }}</span>
                @endif
            </header>
            <p class="lv-health-about">
                Failing health checks, nodes that did not answer the panel, and servers whose install failed, as the panel
                knew them when this page opened.
            </p>
        </div>
        @foreach ($needs as $need)
            <div class="lv-needs-row">
                <span>{{ $need['what'] }}</span>
                <a href="{{ $need['url'] }}" wire:navigate>{{ $need['go'] }}</a>
            </div>
        @endforeach
    </section>
</x-filament-widgets::widget>
