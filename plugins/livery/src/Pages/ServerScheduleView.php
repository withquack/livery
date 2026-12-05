<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Server\Resources\Schedules\Pages\ViewSchedule;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use QuackHost\Livery\ScheduleTasks;

/**
 * A schedule as someone who may only look at it sees it: the same form, read-only, and its tasks as livery's list of
 * steps (ScheduleTasks); "Edit" in words for whoever may, where Pelican draws a calendar.
 */
class ServerScheduleView extends ViewSchedule
{
    /** @return Action[] */
    protected function getDefaultHeaderActions(): array
    {
        return [
            EditAction::make()->label('Edit')->hiddenLabel(false)->tooltip(null)->icon(null)->button()->color('gray'),
        ];
    }

    /** Titled by the schedule, as every thing's own page is: "Nightly backup". */
    public function getTitle(): string
    {
        return $this->getRecord()->name;
    }

    protected function getAllRelationManagers(): array
    {
        return [ScheduleTasks::class];
    }

    /** Filament knows a resource's pages by class: this one answers to the name of the page it stands in for. */
    protected static function resolveResourcePageName(): string
    {
        return ViewSchedule::getResourcePageName();
    }
}
