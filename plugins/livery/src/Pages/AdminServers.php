<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Admin\Resources\Servers\Pages\ListServers;
use App\Models\Server;
use Filament\Tables\Table;
use QuackHost\Livery\Words;

/**
 * The admin side's servers, headed as every list in QuackPlane is (Admin.php has the rest). Pelican makes this table in
 * the page, not the resource, so it is changed here. LiveryProvider puts this in Pelican's page's place.
 */
class AdminServers extends ListServers
{
    public function table(Table $table): Table
    {
        return Words::rows(Words::head(parent::table($table), 'Servers', fn () => (string) Server::query()->count(),
            words: ['create' => 'New server'],
            about: 'Every server on every node, whoever owns it.',
        ), open: 'edit');
    }

    protected static function resolveResourcePageName(): string
    {
        return ListServers::getResourcePageName();
    }
}
