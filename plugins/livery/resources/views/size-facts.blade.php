{{-- Facts, each's name in small gray print over it: a server's size, as the list of servers shows its gauges, or what a
     schedule comes to (Schedules::facts), whose longer facts take wider columns. --}}
<dl class="lv-facts {{ $class ?? '' }}">
    @foreach ($facts as $name => $value)
        <div>
            <dt>{{ $name }}</dt>
            <dd>{{ $value }}</dd>
        </div>
    @endforeach
</dl>
