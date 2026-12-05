<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Admin\Resources\Plugins\Pages\ListPlugins;
use Filament\Actions\Action;
use Filament\Tables\Table;
use QuackHost\Livery\Words;

/**
 * The admin side's plugins, headed as every list in QuackPlane is (Admin.php has the rest), with the order they load
 * in changed by a button in words, not a picture of arrows. LiveryProvider puts this in Pelican's page's place.
 */
class AdminPlugins extends ListPlugins
{
    public function table(Table $table): Table
    {
        return Words::head(parent::table($table), 'Plugins',
            words: ['import_from_file' => 'Import from file', 'import_from_url' => 'Import from URL'],
            about: "Additions to this panel, loaded in the order shown. Livery, QuackPlane's look, is one.",
        )->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering) => $action
            ->label($isReordering ? 'Done' : 'Change load order')->hiddenLabel(false)->tooltip(null)->icon(null)->color('gray')->button());
    }

    protected static function resolveResourcePageName(): string
    {
        return ListPlugins::getResourcePageName();
    }
}
