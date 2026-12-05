{{-- The goose and the name, as at the near end of quack.host's header. GooseQuack is QuackHost's drawing, laid in by
     QuackPlane's build (and by local.sh, from tarmac), not kept here; without it, the name stands alone. --}}
@php($goose = plugin_path('livery', 'resources', 'goose.svg'))
<span class="lv-brand">@if (is_file($goose)){!! file_get_contents($goose) !!}@endif<span>{{ config('app.name') }}</span></span>
