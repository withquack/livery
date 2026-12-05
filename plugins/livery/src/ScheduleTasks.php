<?php

namespace QuackHost\Livery;

use App\Extensions\Tasks\TaskSchemaInterface;
use App\Extensions\Tasks\TaskService;
use App\Filament\Server\Resources\Schedules\RelationManagers\TasksRelationManager;
use App\Models\Schedule;
use App\Models\Task;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\FontFamily;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * A schedule's tasks, as steps: each numbered, by what it does and with what, when it runs after the one before, and
 * what a failure does to the rest. Pelican's own list does the saving, the checks on who may do what, and the activity
 * log; this one says it in words where Pelican draws a pencil and a bin on top of each other, a plus and two arrows.
 * The schedule's own pages (Pages/ServerSchedule*) show this one where Pelican's would be.
 */
class ScheduleTasks extends TasksRelationManager
{
    /** Drawn with the page, as its form is: Filament draws it once scrolled to, an empty box until then. */
    protected static ?bool $isLazyLoaded = false;

    /** Each kind of task by what it does, where Pelican names it for what it sends ("Send Power Action"). */
    private const KINDS = [
        'command' => 'Send a command',
        'power' => 'Start, stop or restart',
        'backup' => 'Back up',
        'delete_files' => 'Delete files',
    ];

    public function table(Table $table): Table
    {
        /** @var Schedule $schedule */
        $schedule = $this->getOwnerRecord();
        $limit = (int) config('panel.client_features.schedules.per_schedule_task_limit', 10);
        $full = fn () => $schedule->tasks()->count() >= $limit;
        // Pelican waits between tasks by queueing each for later, which a queue that runs at once (local) cannot do.
        $waits = config('queue.default') !== 'sync';
        $form = $this->taskForm($schedule, $waits);

        // Headed first: Pelican hides every Create button's words behind a picture, which the head would take for a
        // picture to put in words, gray.
        $table = Words::head(parent::table($table), 'Tasks', fn () => $schedule->tasks()->count() . ' of ' . $limit);

        foreach ($table->getRecordActions() as $action) {
            if ($action instanceof EditAction) {
                $action->label('Change')->hiddenLabel(false)->tooltip(null)->icon(null)->link()->color('gray')->schema($form)
                    ->modalHeading('Change this task')->modalSubmitActionLabel('Save');
            }

            if ($action instanceof DeleteAction) {
                $action->label('Remove')->hiddenLabel(false)->tooltip(null)->icon(null)->link()->color('gray')
                    ->modalHeading('Remove this task?')->modalSubmitActionLabel('Remove');
            }
        }

        foreach ($table->getHeaderActions() as $action) {
            if ($action instanceof CreateAction) {
                $action->label('Add a task')->hiddenLabel(false)->icon(null)->button()->color('primary')->schema($form)
                    ->tooltip(fn () => $full() ? "A schedule holds up to {$limit} tasks. Remove one to add another." : null)
                    ->modalHeading('Add a task')->modalSubmitActionLabel('Add');
            }
        }

        $last = fn () => $schedule->tasks()->orderByDesc('sequence_id')->value('id');

        // Reordering in words, "Reorder" and then "Done", where Pelican draws two arrows and then a tick; and only once
        // there are two tasks to put in order. Filament keeps it under the head, the one button it shows while the
        // tasks are being dragged.
        return $table
            ->reorderable('sequence_id', fn () => $schedule->tasks()->count() > 1)
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering) => $action
                ->label($isReordering ? 'Done' : 'Reorder')->hiddenLabel(false)->tooltip(null)->icon(null)->button()->color('gray'))
            ->columns([
                TextColumn::make('step')
                    ->label('Step')
                    ->rowIndex(),
                TextColumn::make('action')
                    ->label('Does')
                    ->state(fn (Task $task) => Schedules::task($task)),
                TextColumn::make('payload')
                    ->label('With')
                    ->state(fn (Task $task) => self::payloadWords($task))
                    ->fontFamily(fn (Task $task) => in_array($task->action, ['command', 'delete_files'], true) ? FontFamily::Mono : null)
                    ->wrap(),
                TextColumn::make('time_offset')
                    ->label('When')
                    ->visible($waits)
                    ->state(fn (Task $task) => match (true) {
                        $task->isFirst() => 'At the set time',
                        (int) $task->time_offset === 0 => 'Right after the one before',
                        default => $task->time_offset . ' ' . ((int) $task->time_offset === 1 ? 'second' : 'seconds') . ' after the one before',
                    }),
                TextColumn::make('continue_on_failure')
                    ->label('If it fails')
                    ->state(fn (Task $task) => $task->id === $last() ? '' : ($task->continue_on_failure ? 'The rest still run' : 'The rest are skipped')),
            ])
            ->emptyStateHeading('No tasks yet')
            ->emptyStateDescription('A schedule does nothing until it has a task: a command, a restart, a backup.');
    }

    /** A task's own words: the command it sends, the files it deletes, what its backup leaves out. */
    public static function payloadWords(Task $task): string
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $task->payload, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return match ($task->action) {
            'power' => '',
            'command' => (string) $task->payload,
            'backup' => $lines === [] ? 'Everything' : 'Everything but ' . implode(', ', $lines),
            default => implode(', ', $lines),
        };
    }

    /**
     * Adding or changing a task: what it does, as choices side by side; what that needs; how long to wait after the
     * one before; and whether a failure stops the rest.
     *
     * @return Component[]
     */
    private function taskForm(Schedule $schedule, bool $waits): array
    {
        /** @var TaskService $service */
        $service = app(TaskService::class);
        $kinds = $service->getAll();
        $first = collect(array_keys(self::KINDS))->merge(array_keys($kinds))
            ->first(fn (string $id) => isset($kinds[$id]) && $kinds[$id]->canCreate($schedule, user()));

        return [
            ToggleButtons::make('action')
                ->label('Does')
                ->options(collect(self::KINDS)->only(array_keys($kinds))
                    ->merge(collect($kinds)->except(array_keys(self::KINDS))->map(fn (TaskSchemaInterface $kind) => $kind->getName()))
                    ->all())
                ->disableOptionWhen(fn (string $value) => !$kinds[$value]->canCreate($schedule, user()))
                ->inline()
                ->required()
                ->live()
                ->default($first)
                ->afterStateUpdated(fn ($state, Set $set) => $set('payload', isset($kinds[$state]) ? $kinds[$state]->getDefaultPayload() : null)),
            Group::make(fn (Get $get) => isset($kinds[$get('action')]) ? $this->payloadForm($schedule, $kinds[$get('action')]) : []),
            TextInput::make('time_offset')
                ->label('Wait after the task before')
                ->hidden(fn (?Task $record) => !$waits || $schedule->tasks()->doesntExist() || $record?->isFirst())
                ->default(0)
                ->integer()
                ->minValue(0)
                ->maxValue(900)
                ->suffix('seconds')
                ->helperText('Up to 900, 15 minutes. Time for players to read a warning before a restart, say.'),
            Toggle::make('continue_on_failure')
                ->label('If this fails, still run the tasks after it')
                ->helperText('Off, a failure skips the rest until the next time the schedule runs.'),
        ];
    }

    /** @return Component[] */
    private function payloadForm(Schedule $schedule, TaskSchemaInterface $kind): array
    {
        return match ($kind->getId()) {
            'command' => [
                TextInput::make('payload')
                    ->label('Command')
                    ->placeholder('say Restarting in one minute')
                    ->helperText('As you would type it into the console.')
                    ->extraInputAttributes(['class' => 'lv-cron'])
                    ->required(),
            ],
            'power' => [
                ToggleButtons::make('payload')
                    ->label('Power')
                    ->options(['start' => 'Start', 'restart' => 'Restart', 'stop' => 'Stop', 'kill' => 'Kill'])
                    ->disableOptionWhen(fn (string $value) => !$kind->canCreate($schedule, user(), $value))
                    ->inline()
                    ->required()
                    ->default($kind->getDefaultPayload())
                    ->helperText('Stop shuts the server down with its own stop command, saving as it goes. Kill ends it at once.'),
            ],
            'backup' => [
                Textarea::make('payload')
                    ->label('Leave out')
                    ->placeholder("logs/\n*.tmp")
                    ->helperText('One file, folder or pattern a line. Empty, the backup takes everything.')
                    ->extraInputAttributes(['class' => 'lv-cron'])
                    ->autosize(),
            ],
            'delete_files' => [
                Textarea::make('payload')
                    ->label('Files to delete')
                    ->placeholder("logs/old/\ncrash-reports/")
                    ->helperText("One a line, from the server's own folder, as Files shows it.")
                    ->extraInputAttributes(['class' => 'lv-cron'])
                    ->required()
                    ->autosize(),
            ],
            default => $kind->getPayloadForm(),
        };
    }
}
