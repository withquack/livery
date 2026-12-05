<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Admin\Resources\Eggs\Pages\ListEggs;
use App\Models\Egg;
use Filament\Tables\Table;
use QuackHost\Livery\Words;

/**
 * The admin side's eggs, headed as every list in QuackPlane is (Admin.php has the rest). Importing is the list's main
 * button: an egg is nearly always brought in, from a file or a link, not written here. Pelican makes this table in the
 * page, not the resource, so it is changed here. LiveryProvider puts this in Pelican's page's place.
 */
class AdminEggs extends ListEggs
{
    public function table(Table $table): Table
    {
        return Words::rows(Words::head(parent::table($table), 'Eggs', fn () => (string) Egg::query()->count(),
            words: ['create' => 'New egg'],
            main: 'import',
            about: 'Kinds of server. An egg says which image a server runs in, how it installs and starts, and which '
                . "settings its owner may change; every server is made from one. Pelican's own are at "
                . 'github.com/pelican-eggs.',
        ), open: 'edit');
    }

    protected static function resolveResourcePageName(): string
    {
        return ListEggs::getResourcePageName();
    }
}
