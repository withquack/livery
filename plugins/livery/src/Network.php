<?php

namespace QuackHost\Livery;

use App\Enums\SubuserPermission;
use App\Facades\Activity;
use App\Models\Allocation;
use App\Models\Server;
use App\Services\Allocations\AssignmentService;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DetachAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;

/**
 * A server's ports (Pelican's "Network", its allocations), as QuackHost has them: each port by its address, what it is
 * for, and which one players join by; and a button to open another, whose number the owner chooses. Pelican's own
 * button opens a random port from one range, and only when a setting allows it; this one keeps to that setting too
 * (PANEL_CLIENT_ALLOCATIONS_ENABLED), and to the server's limit of ports.
 */
class Network
{
    public const LOWEST = 1024;

    public const HIGHEST = 65535;

    public static function table(Table $table): Table
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        $notes = collect($table->getColumns())->first(fn ($column) => $column instanceof TextInputColumn);
        $notes?->label('What it is for')->placeholder('Add a note');

        $full = fn () => $server->allocations()->count() >= $server->allocation_limit;

        return $table
            ->columns(array_values(array_filter([
                TextColumn::make('address')
                    ->label('Address')
                    // An admin may hide a port's number (Show port, off), where players reach the server by a name
                    // that carries it already; then the address is the name alone.
                    ->state(fn (Allocation $allocation) => $allocation->alias . ($allocation->show_port ? ':' . $allocation->port : ''))
                    ->fontFamily(FontFamily::Mono)
                    ->copyable()
                    ->copyMessage('Copied'),
                $notes,
                TextColumn::make('primary')
                    ->label('Players join by')
                    ->state(fn (Allocation $allocation) => $allocation->id === $server->allocation_id ? 'This one' : 'Make it this one')
                    ->color(fn (Allocation $allocation) => $allocation->id === $server->allocation_id ? null : 'gray')
                    ->action(fn (Allocation $allocation) => $allocation->id !== $server->allocation_id
                        && user()?->can(SubuserPermission::AllocationUpdate, $server)
                        && $server->update(['allocation_id' => $allocation->id])),
            ])))
            ->recordActions(collect($table->getRecordActions())
                ->each(fn ($action) => $action instanceof DetachAction
                    ? $action->label('Close')->icon(null)->color('gray')->modalHeading('Close this port?')
                        ->modalDescription('Players and programs can no longer reach the server on it once the server restarts.')
                        ->modalSubmitActionLabel('Close')
                    : null)
                ->all())
            ->heading(fn () => new HtmlString(view('livery::table-head', [
                'title' => 'Ports',
                'count' => $server->allocations()->count() . ' of ' . $server->allocation_limit,
            ])->render()))
            ->toolbarActions([])
            ->headerActions([
                Action::make('open_port')
                    ->label('Open a port')
                    ->button()
                    ->color('primary')
                    ->authorize(fn () => user()?->can(SubuserPermission::AllocationCreate, $server))
                    ->hidden(fn () => !config('panel.client_features.allocations.enabled'))
                    ->disabled(fn () => $server->allocation === null || $full())
                    ->tooltip(fn () => $full() ? "This server has all {$server->allocation_limit} of its ports. Close one to open another." : null)
                    ->modalHeading('Open a port')
                    ->modalDescription(fn () => 'On ' . $server->allocation?->alias . '. The server takes it up the next time it starts.')
                    ->modalSubmitActionLabel('Open')
                    ->schema([
                        TextInput::make('port')
                            ->label('Port')
                            ->required()
                            ->integer()
                            ->minValue(self::LOWEST)
                            ->maxValue(self::HIGHEST)
                            ->helperText('Any number from ' . self::LOWEST . ' to ' . self::HIGHEST . ' that is not in use.')
                            ->rule(fn () => self::free($server)),
                        TextInput::make('notes')
                            ->label('What it is for')
                            ->placeholder('Voice chat, a web map, …')
                            ->maxLength(255),
                    ])
                    ->action(function (array $data) use ($server) {
                        $allocation = self::open($server, (int) $data['port'], $data['notes'] ?? null);

                        Activity::event('server:allocation.create')
                            ->subject($allocation)
                            ->property('allocation', $allocation->address)
                            ->log();

                        Notification::make()
                            ->title("Port {$allocation->port} is open")
                            ->body('Restart the server to start using it.')
                            ->success()
                            ->send();
                    }),
            ]);
    }

    /** A rule for the port asked for: not one Wings itself listens on, and not another server's on this address. */
    public static function free(Server $server): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($server) {
            $port = (int) $value;
            $node = $server->node;

            if (in_array($port, array_filter([$node->daemon_listen, $node->daemon_sftp, $node->daemon_connect]), true)) {
                $fail("Port {$port} is the node's own.");

                return;
            }

            $taken = Allocation::withoutGlobalScopes()
                ->where('node_id', $server->node_id)
                ->where('ip', $server->allocation?->ip)
                ->where('port', $port)
                ->whereNotNull('server_id')
                ->value('server_id');

            if ($taken !== null) {
                $fail($taken === $server->id ? "This server has port {$port} already." : "Port {$port} is in use on this address.");
            }
        };
    }

    /** Gives the server the port on its own address, making the port on the node first if it is not there yet. */
    public static function open(Server $server, int $port, ?string $notes): Allocation
    {
        return DB::transaction(function () use ($server, $port, $notes) {
            $primary = $server->allocation;
            $find = fn () => Allocation::withoutGlobalScopes()
                ->lockForUpdate()
                ->where('node_id', $server->node_id)
                ->where('ip', $primary->ip)
                ->where('port', $port)
                ->first();

            if (!$find()) {
                app(AssignmentService::class)->handle($server->node, [
                    'allocation_ip' => $primary->ip,
                    'allocation_alias' => $primary->ip_alias,
                    'allocation_ports' => [$port],
                ]);
            }

            // Made from a server's page, the port is already that server's: Filament gives what is made there to it.
            $allocation = $find();
            abort_if($allocation === null || !in_array($allocation->server_id, [null, $server->id], true), 409, "Port {$port} is in use on this address.");

            $allocation->update(['server_id' => $server->id, 'notes' => filled($notes) ? $notes : null]);

            return $allocation->refresh();
        });
    }
}
