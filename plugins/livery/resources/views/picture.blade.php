{{-- A picture drawn into resources/art/ by QuackPlane's build (they are QuackHost's, not kept here), on a tone, as
     land's pictures stand; without it, nothing. It says nothing the page does not, so screen readers pass it by. --}}
@php($file = plugin_path('livery', 'resources', 'art', "$name.svg"))
@if (is_file($file))
    <div class="lv-picture" aria-hidden="true">{!! file_get_contents($file) !!}</div>
@endif
