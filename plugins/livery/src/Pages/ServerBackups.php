<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Server\Resources\Backups\Pages\ListBackups;
use Filament\Actions\Action;

/**
 * Pelican's list of backups, without the bell in its header: it set whether to be emailed about backups, and QuackPlane
 * sends no mail yet. LiveryProvider puts this in Pelican's page's place, and says what the list's own button does.
 */
class ServerBackups extends ListBackups
{
    /** @return Action[] */
    protected function getDefaultHeaderActions(): array
    {
        return [];
    }

    /** Filament knows a resource's pages by class: this one answers to the name of the page it stands in for. */
    protected static function resolveResourcePageName(): string
    {
        return ListBackups::getResourcePageName();
    }
}
