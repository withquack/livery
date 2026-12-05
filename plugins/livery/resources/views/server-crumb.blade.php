{{-- On a server's pages, after the goose and QuackPlane at the top of the list down the left: the server's name, as the
     next step of a path, leading to its console. QuackPlane before it leads home, to the list of servers. --}}
<span class="lv-crumb" aria-hidden="true">/</span>
<a href="{{ \App\Filament\Server\Pages\Console::getUrl(tenant: $server) }}" class="lv-crumb-server" title="{{ $server->name }}">{{ $server->name }}</a>
