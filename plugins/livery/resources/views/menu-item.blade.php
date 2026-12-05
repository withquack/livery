{{-- A row of the account menu, as on quack.host: what it is, what it is for, and its key. --}}
<span class="lv-menu-item"><span><span class="lv-menu-name">{{ $name }}</span>@if ($does)<span class="lv-menu-does">{{ $does }}</span>@endif</span>@if ($key)<kbd>{{ $key }}</kbd>@endif</span>
