<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Server\Pages\Console;
use App\Filament\Server\Widgets\ServerCpuChart;
use App\Filament\Server\Widgets\ServerDiskIoChart;
use App\Filament\Server\Widgets\ServerMemoryChart;
use App\Filament\Server\Widgets\ServerNetworkChart;
use App\Filament\Server\Widgets\ServerOverview;
use App\Models\Server;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Livewire;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;
use Livewire\Attributes\On;
use QuackHost\Livery\Whitelist;

/**
 * Pelican's console, its graphs there with the page: Filament draws a graph only once it is scrolled into view, so
 * they came in one by one under the console. And they stay while the server is stopped or restarting: Pelican drops
 * them the moment it reads "offline", so a restart emptied the page under the console and drew them again from
 * nothing. Kept, they hold the last minutes, and the next run carries on from them. They still go while the server is
 * installing, suspended or moving, when there is nothing to show. LiveryProvider puts this in Pelican's page's place.
 *
 * Only graphs this page has drawn stay: a graph is let in once, while the server runs, and then not asked again. A page
 * opened on a stopped server, or on one whose node does not answer, has nothing to keep, and a graph made then asks
 * for itself whether it may be shown and, told no, answers the whole page with 403 Forbidden.
 */
class ServerConsolePage extends Console
{
    private const GRAPHS = [ServerCpuChart::class, ServerMemoryChart::class, ServerNetworkChart::class, ServerDiskIoChart::class];

    /** Whether this page has drawn its graphs, and so has them to keep. */
    public bool $graphsDrawn = false;

    /**
     * The power buttons as the server stands, from the first frame. Pelican starts them at Offline whatever the server
     * is doing, so a running server's page opened with Start lit and Stop gray until its socket said otherwise a second
     * later. The head beside them already asks (Server::condition), and the answer is cached, so this asks nothing more.
     */
    public function mount(): void
    {
        parent::mount();

        /** @var Server $server */
        $server = Filament::getTenant();
        if ($server->status === null) {
            $this->status = $server->retrieveStatus();
        }
    }

    /**
     * What the console offers when the server prints a line it knows, as Pelican opens it, but for a player turned away
     * by the whitelist: that offer names the player, read from the line Wings sends with the match.
     */
    #[On('mount-feature')]
    public function mountFeature(string $data): void
    {
        $match = json_decode($data);

        if (data_get($match, 'key') !== 'whitelist') {
            parent::mountFeature($data);

            return;
        }

        /** @var Server $server */
        $server = Filament::getTenant();
        $feature = $this->featureService->get('whitelist');

        if (!$feature?->authorize(user(), $server)) {
            return;
        }

        $arguments = ['player' => Whitelist::player((string) data_get($match, 'line', ''))];

        if ($this->getMountedAction()) {
            $this->replaceMountedAction('whitelist', $arguments);
        } else {
            $this->mountAction('whitelist', $arguments);
        }
    }

    /**
     * Pelican's power buttons, with Kill's warning said plainly. Kill stands where Stop was while the server is still
     * stopping, so its dialog says what it does that Stop does not: it does not wait. Pelican's warns, in a tooltip
     * and with a "Are you sure?", that it "can result in data corruption and/or data loss!".
     *
     * @return array<Action|ActionGroup>
     */
    protected function getDefaultHeaderActions(): array
    {
        $actions = parent::getDefaultHeaderActions();

        foreach ($actions as $group) {
            foreach ($group instanceof ActionGroup ? $group->getActions() : [] as $action) {
                if ($action instanceof Action && $action->getName() === 'kill') {
                    $action->tooltip(null)
                        ->icon(null)
                        ->modalIcon(null)
                        ->modalHeading(fn (Server $server) => "Kill {$server->name}?")
                        ->modalDescription('It is still stopping. Kill ends it now, without letting it finish: what it has not saved yet is lost, and a file it is writing can be left broken.')
                        ->modalSubmitActionLabel('Kill')
                        ->modalCancelActionLabel('Let it stop');
                }
            }
        }

        return $actions;
    }

    /**
     * Pelican's widgets but its overview, whose state, address and disk the server's head says (server-head.blade.php).
     * Hidden, it still loaded late, and its gray placeholder stood over the console until it did.
     *
     * @return class-string<Widget>[]
     */
    public function getWidgets(): array
    {
        return array_values(array_filter(parent::getWidgets(), fn ($widget) => $widget !== ServerOverview::class));
    }

    /** @return array<class-string<Widget> | WidgetConfiguration> */
    public function getVisibleWidgets(): array
    {
        $visible = parent::getVisibleWidgets();

        $widgets = array_filter(
            $this->getWidgets(),
            fn ($widget) => in_array($widget, $visible, true) || ($this->graphsStay() && in_array($widget, self::GRAPHS, true)),
        );

        return array_values(array_map(
            fn ($widget) => is_string($widget) && in_array($widget, self::GRAPHS, true) ? $widget::make(['lazy' => false]) : $widget,
            $widgets,
        ));
    }

    /**
     * Each widget as a Livewire component, as Filament makes them, which asks every widget's canView() a second time:
     * here a graph passes while the server is only stopped.
     *
     * @param  array<string | WidgetConfiguration>  $widgets
     * @param  array<string, mixed>  $data
     * @return array<Component>
     */
    #[Unexposed]
    public function getWidgetsSchemaComponents(array $widgets, array $data = []): array
    {
        $components = [];

        foreach (array_values($widgets) as $index => $widget) {
            $class = $this->normalizeWidgetClass($widget);
            $graph = in_array($class, self::GRAPHS, true);

            if (!$class::canView() && !($this->graphsStay() && $graph)) {
                continue;
            }

            if ($graph) {
                $this->graphsDrawn = true;
            }

            $properties = $widget instanceof WidgetConfiguration
                ? [...$class::getDefaultProperties(), ...$widget->getProperties()]
                : $class::getDefaultProperties();

            $components[] = Livewire::make($class, fn (): array => [...$this->getWidgetData(), ...$data, ...$properties])
                ->key("{$class}-{$index}")
                ->liberatedFromContainerGrid();
        }

        return $components;
    }

    private function graphsStay(): bool
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return $this->graphsDrawn && !$server->isInConflictState();
    }
}
