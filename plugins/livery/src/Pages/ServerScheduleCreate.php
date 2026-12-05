<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Server\Resources\Schedules\Pages\CreateSchedule;
use Filament\Actions\Action;

/**
 * Pelican's page for a new schedule, which, once made, goes on to the schedule's own page, where its tasks are added:
 * Pelican's goes to a page that only shows it, one click short of that.
 */
class ServerScheduleCreate extends CreateSchedule
{
    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Create schedule');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResourceUrl('edit', ['record' => $this->getRecord()]);
    }

    /** Filament knows a resource's pages by class: this one answers to the name of the page it stands in for. */
    protected static function resolveResourcePageName(): string
    {
        return CreateSchedule::getResourcePageName();
    }
}
