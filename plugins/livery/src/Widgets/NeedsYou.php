<?php

namespace QuackHost\Livery\Widgets;

use App\Enums\ServerState;
use App\Filament\Admin\Pages\Health;
use App\Filament\Admin\Resources\Nodes\NodeResource;
use App\Filament\Admin\Resources\Servers\ServerResource;
use App\Models\Node;
use App\Models\Server;
use Filament\Widgets\Widget;
use Spatie\Health\ResultStores\ResultStore;

/**
 * The admin dashboard: what needs an admin, and nothing else. Each row says what is wrong in a sentence and leads to
 * the page where it is put right; what another page already shows in full (the health checks) is summed up here and
 * left there. Read when the page opens, from what the panel already knows: no node is asked anything, so a stopped
 * node is not woken and the page does not wait on one. LiveryTheme puts this in the place of Pelican's widgets.
 */
class NeedsYou extends Widget
{
    protected string $view = 'livery::needs-you';

    protected int|string|array $columnSpan = 'full';

    /** @return array{needs: list<array{what: string, go: string, url: string}>} */
    protected function getViewData(): array
    {
        $needs = [];

        if (Node::query()->doesntExist()) {
            $needs[] = ['what' => 'There are no nodes yet: a server needs one to run on.', 'go' => 'New node', 'url' => NodeResource::getUrl('create')];
        }

        // Health's checks, failing or warning, by name; the Health page has what each found.
        $results = app(ResultStore::class)->latestResults(); // @phpstan-ignore myCustomRules.forbiddenGlobalFunctions
        $failing = collect($results?->storedCheckResults ?? [])
            ->filter(fn ($result) => in_array($result->status, ['failed', 'crashed', 'warning'], true))
            ->map(fn ($result) => trans('admin/health.results.' . preg_replace('/\s+/', '', mb_strtolower($result->label)) . '.label'))
            ->values();
        if ($failing->isNotEmpty()) {
            $all = count($results->storedCheckResults);
            $names = $failing->count() > 1 ? $failing->slice(0, -1)->join(', ') . ' and ' . $failing->last() : $failing->first();
            $needs[] = [
                'what' => ($failing->count() === 1 ? "1 of {$all} health checks needs" : "{$failing->count()} of {$all} health checks need") . " something done: {$names}.",
                'go' => 'Open Health',
                'url' => Health::getUrl(),
            ];
        }

        // A node whose Wings did not answer the panel's last call: the panel stops asking it for a while.
        foreach (Node::query()->get() as $node) {
            if ($node->isUnreachable()) {
                $needs[] = ['what' => "Wings on {$node->name} did not answer the panel's last call.", 'go' => 'Open node', 'url' => NodeResource::getUrl('edit', ['record' => $node])];
            }
        }

        // A server whose install or reinstall failed stays unusable until it is run again.
        foreach (Server::query()->whereIn('status', [ServerState::InstallFailed, ServerState::ReinstallFailed])->get() as $server) {
            $needs[] = ['what' => "{$server->name}'s install failed: its owner cannot start it until it is installed again.", 'go' => 'Open server', 'url' => ServerResource::getUrl('edit', ['record' => $server])];
        }

        return ['needs' => $needs];
    }
}
