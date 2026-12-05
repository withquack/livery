<?php

namespace QuackHost\Livery\Pages;

use App\Enums\ScheduleStatus;
use App\Enums\SubuserPermission;
use App\Facades\Activity;
use App\Filament\Components\Actions\ExportScheduleAction;
use App\Filament\Server\Resources\Schedules\Pages\EditSchedule;
use App\Models\Schedule;
use App\Services\Schedules\ProcessScheduleService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use QuackHost\Livery\ScheduleTasks;

/**
 * A schedule's own page: its buttons in words, Save the orange one; "Run now" says why it cannot, where it cannot,
 * and what it did; and its tasks as livery's list of steps (ScheduleTasks).
 */
class ServerScheduleEdit extends EditSchedule
{
    /** @return Action[] */
    protected function getDefaultHeaderActions(): array
    {
        $empty = fn (Schedule $schedule) => $schedule->tasks()->doesntExist();
        $running = fn (Schedule $schedule) => $schedule->status === ScheduleStatus::Processing;

        return [
            DeleteAction::make()
                ->label('Delete')
                ->hiddenLabel(false)
                ->tooltip(null)
                ->icon(null)
                ->button()
                ->color('gray')
                ->extraAttributes(['class' => 'lv-danger'], merge: true)
                ->modalHeading(fn (Schedule $schedule) => "Delete {$schedule->name}?")
                ->modalDescription('Its tasks go with it.')
                ->after(function (Schedule $schedule) {
                    Activity::event('server:schedule.delete')
                        ->property('name', $schedule->name)
                        ->log();
                }),
            ExportScheduleAction::make()
                ->label('Export')
                ->hiddenLabel(false)
                ->tooltip(null)
                ->icon(null)
                ->button()
                ->color('gray'),
            Action::make('run_now')
                ->label(fn (Schedule $schedule) => $running($schedule) ? 'Running' : 'Run now')
                ->button()
                ->color('gray')
                ->authorize(fn () => user()?->can(SubuserPermission::ScheduleUpdate, Filament::getTenant()))
                ->disabled(fn (Schedule $schedule) => $empty($schedule) || $running($schedule))
                ->tooltip(fn (Schedule $schedule) => $empty($schedule) ? 'Add a task first.' : null)
                ->action(function (ProcessScheduleService $service, Schedule $schedule) {
                    $service->handle($schedule, true);

                    Activity::event('server:schedule.execute')
                        ->subject($schedule)
                        ->property('name', $schedule->name)
                        ->log();

                    Notification::make()
                        ->title("{$schedule->name} is running")
                        ->body('Its tasks run one after another. Activity lists each.')
                        ->success()
                        ->send();

                    // The page's schedule as the run left it, so "Last" says it ran.
                    $schedule->refresh();
                    $this->fillForm();
                }),
            Action::make('save')
                ->label('Save')
                ->button()
                ->color('primary')
                ->action('save')
                ->keyBindings(['mod+s']),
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
        return EditSchedule::getResourcePageName();
    }
}
