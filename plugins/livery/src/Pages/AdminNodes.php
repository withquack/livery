<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Admin\Resources\Nodes\Pages\ListNodes;
use App\Models\Node;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use QuackHost\Livery\Admin;
use QuackHost\Livery\Words;

/**
 * The admin side's nodes, headed as every list in QuackPlane is (Admin.php has the rest). Pelican makes this table in
 * the page, not the resource, so it is changed here. LiveryProvider puts this in Pelican's page's place.
 */
class AdminNodes extends ListNodes
{
    public function table(Table $table): Table
    {
        $table = parent::table($table);

        // How the panel and browsers reach the node, and whether new servers may be put on it by themselves, in words
        // where Pelican draws a crossed-out lock and an eye.
        Admin::column($table, 'scheme', TextColumn::make('scheme')
            ->label('Connection')
            ->visibleFrom('xl')
            ->formatStateUsing(fn (?string $state) => strtoupper((string) $state)));
        Admin::column($table, 'public', TextColumn::make('public')
            ->label('Public')
            ->visibleFrom('lg')
            ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No'));

        return Words::rows(Words::head($table, 'Nodes', fn () => (string) Node::query()->count(),
            words: ['create' => 'New node'],
            about: 'The machines servers run on. Each runs Wings, which starts and stops its servers and reports back to '
                . 'this panel.',
        ), open: 'edit');
    }

    protected static function resolveResourcePageName(): string
    {
        return ListNodes::getResourcePageName();
    }
}
