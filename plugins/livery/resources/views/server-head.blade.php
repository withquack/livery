{{-- The server's head, as the drawing's: its name and state, and under them its address (and its disk, while nearly
     full), beside the buttons that start and stop it. It belongs to the server, not to any one of its pages, so it heads them all.
     For someone with more than one server, the name opens a list of the others, each to the same page of its own.
     Its state and disk carry the ids the console's live updates write to, so on the console they change as they do. --}}
@php
    use App\Enums\ServerResourceType;

    $servers = collect(filament()->getUserTenants(user()))->sortBy('name');
@endphp
<div class="lv-server-head">
    <div class="lv-server-name">
        @if ($servers->count() > 1)
            <x-filament::dropdown placement="bottom-start" width="xs" class="lv-switch">
                <x-slot name="trigger">
                    <button type="button" class="lv-switch-btn" aria-label="Switch server">
                        <span>{{ $server->name }}</span>
                        <svg viewBox="0 0 16 16" width="16" height="16" fill="currentColor" aria-hidden="true">
                            <path d="M8 11 3 6l.7-.7L8 9.6l4.3-4.3.7.7z"></path>
                        </svg>
                    </button>
                </x-slot>

                <x-filament::dropdown.list>
                    @foreach ($servers as $other)
                        <x-filament::dropdown.list.item
                            tag="a"
                            :href="filament()->getUrl($other)"
                            :class="$other->is($server) ? 'lv-switch-here' : null"
                        >
                            <span class="lv-switch-item">
                                <span>{{ $other->name }}</span>
                                <span class="lv-mono">{{ $other->allocation?->display_address }}</span>
                            </span>
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            </x-filament::dropdown>
        @else
            <span>{{ $server->name }}</span>
        @endif
        {{-- The dot follows the page as Livewire redraws it; the words are the console's once it writes them ("Running
             (1h 28m)"), so a redraw does not put back the bare "Running" for the next second. --}}
        <span class="lv-state lv-state-{{ $server->condition->getColor() }}"><span id="server-stat-status" wire:ignore>{{ $server->condition->getLabel() }}</span></span>
    </div>
    <div class="lv-server-meta">
        @if ($server->allocation)
            @include('livery::copy', ['text' => $server->allocation->display_address, 'class' => 'lv-mono'])
        @else
            <span class="lv-mono">{{ trans('server/dashboard.none') }}</span>
        @endif
        {{-- When the node the server runs on is down for maintenance or doesn't answer the panel, so that the state
             beside the name is not taken for the server's own. Pelican's flag for a node that didn't answer lasts 15
             seconds, and the state above, asked of the node first, sets it. --}}
        @if ($server->node->isUnderMaintenance())
            <span class="lv-warning">Node {{ $server->node->name }} is down for maintenance</span>
        @elseif ($server->node->isUnreachable())
            <span class="lv-warning">Node {{ $server->node->name }} isn't answering</span>
        @endif
        {{-- Its disk only while 80 % full or more: a warning, then, in yellow, and otherwise room for nothing. --}}
        @if ($server->disk > 0 && ServerResourceType::Disk->getResourceAmount($server) >= 0.8 * $server->disk * 1024 * 1024)
            <span class="lv-warning">Disk <span id="server-stat-disk">{{ $server->formatResource(ServerResourceType::Disk) }}</span> of {{ $server->formatResource(ServerResourceType::DiskLimit) }}</span>
        @endif
    </div>
</div>
