<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Admin\Resources\Servers\Pages\CreateServer;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

/**
 * Pelican's form for a new server, starting from QuackHost's standard: eight backups, ten ports (the server's own and
 * nine more its owner may open), and five databases. Pelican starts each at none. LiveryProvider puts this in Pelican's page's place.
 *
 * And swap, half the server's memory: Pelican starts it off, so a server that ran out of memory was killed rather than
 * slowed. The swap follows the memory as it is typed, until it is set by hand.
 */
class ServerCreate extends CreateServer
{
    public const STANDARD = ['backup_limit' => 8, 'allocation_limit' => 10, 'database_limit' => 5];

    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        foreach ($schema->getFlatComponents(withHidden: true) as $component) {
            if ($component instanceof TextInput && array_key_exists($component->getName(), self::STANDARD)) {
                $component->default(self::STANDARD[$component->getName()]);
            }

            if ($component instanceof ToggleButtons && $component->getName() === 'swap_support') {
                // Pelican sets 128 MB when "Limited" is chosen; this runs after it.
                $component->default('limited')
                    ->afterStateUpdated(fn ($state, Get $get, Set $set) => $state === 'limited' ? $set('swap', self::swapFor($get('memory'))) : null);
            }

            if ($component instanceof TextInput && $component->getName() === 'memory') {
                $component->live(onBlur: true)
                    ->afterStateUpdated(function ($state, $old, Get $get, Set $set) {
                        if ((int) $get('swap') === self::swapFor($old)) {
                            $set('swap', self::swapFor($state));
                        }
                    });
            }
        }

        return $schema;
    }

    /** A server's standard swap, in MiB, for its memory: half of it. */
    public static function swapFor(mixed $memory): int
    {
        return intdiv(max(0, (int) $memory), 2);
    }

    /** Filament knows a resource's pages by class: this one answers to the name of the page it stands in for. */
    protected static function resolveResourcePageName(): string
    {
        return CreateServer::getResourcePageName();
    }
}
