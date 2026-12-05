<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Server\Resources\Files\Pages\EditFiles;
use App\Filament\Server\Resources\Files\Pages\ListFiles;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Pelican's file editor, as the drawing's: the file's path at the head of its box, each folder in it a way back to
 * that folder, with Save beside it, in orange, and Save and close and Close after it; under them the file. Pelican puts
 * its buttons, with pictures, under the file. LiveryProvider puts this in Pelican's page's place.
 */
class ServerFileEditor extends EditFiles
{
    public function form(Schema $schema): Schema
    {
        $schema = parent::form($schema);

        foreach ($schema->getFlatComponents(withHidden: true) as $component) {
            if ($component instanceof Select && $component->getName() === 'lang') {
                $component->label('Syntax');
            }

            if (!$component instanceof Section) {
                continue;
            }

            // One button, Save, as the drawing's editor has; the path above leads back to the folder.
            $actions = collect($component->getFooterActions())
                ->filter(fn ($action) => $action instanceof Action && $action->getName() === 'fm_save')
                ->map(fn (Action $action) => $action
                    ->label('Save')
                    ->icon(null)
                    ->color('primary')
                    ->after(fn () => $this->dispatch('livery-saved')))
                ->values()
                ->all();

            $parts = explode('/', trim($this->path, '/'));
            $file = array_pop($parts);

            $component
                ->heading(new HtmlString(view('livery::files-head', [
                    'parts' => $parts,
                    'file' => $file,
                    'count' => null,
                    'edited' => true,
                    'url' => fn (string $path) => ListFiles::getUrl(['path' => $path]),
                ])->render()))
                ->headerActions($actions);

            // Filament adds to a section's footer actions and has no way to take them away, so they are cleared here.
            (fn () => $this->footerActions = [])->call($component);
        }

        return $schema;
    }

    /** Named by its file, in the browser's tab ("QuackHost / server.properties"); Pelican leaves it blank, and with no
     * title Filament draws no head for the page, and so no server's head either. */
    public function getTitle(): string
    {
        return basename($this->path);
    }

    /** The file's path heads its box, each folder a link, so the trail above the page would say it twice. */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** Filament knows a resource's pages by class: this one answers to the name of the page it stands in for. */
    protected static function resolveResourcePageName(): string
    {
        return EditFiles::getResourcePageName();
    }
}
