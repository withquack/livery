<?php

namespace QuackHost\Livery\Pages;

use App\Enums\SubuserPermission;
use App\Facades\Activity;
use App\Filament\Components\Forms\Fields\StartupVariable;
use App\Filament\Server\Pages\Console;
use App\Filament\Server\Pages\Startup;
use App\Models\Server;
use App\Services\Servers\ReinstallServerService;
use Exception;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;

/**
 * Pelican's startup page, saying what each setting does when:
 * - a variable the startup command does not use (a game's version, its build) is read only by the game's installer,
 *   so it says a change to it takes effect when the server is reinstalled, and Reinstall stands at the page's head;
 * - a variable's rules, behind an orange picture on each, are left to the field to enforce.
 * LiveryProvider puts this in Pelican's page's place.
 */
class ServerStartup extends Startup
{
    public function form(Schema $schema): Schema
    {
        // The variables are fields of a repeater, made only as its items are, so they are changed as each is made.
        StartupVariable::configureUsing(fn (StartupVariable $variable) => $variable
            ->hintIcon(null)
            ->helperText(fn (StartupVariable $variable) => trim($variable->getVariableDesc() . ' ' . (self::installOnly($variable->getVariableEnv())
                ? 'The installer reads this: reinstall the server for a change to take effect.'
                : ''))));

        return parent::form($schema);
    }

    /** Whether a variable is the installer's alone: the server's startup command never names it. */
    public static function installOnly(?string $env): bool
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return filled($env) && !str_contains($server->startup, '{{' . $env . '}}');
    }

    /** @return Action[] */
    protected function getHeaderActions(): array
    {
        /** @var Server $server */
        $server = Filament::getTenant();

        return [
            Action::make('reinstall')
                ->label('Reinstall')
                ->button()
                ->color('gray')
                ->outlined()
                ->authorize(fn () => user()?->can(SubuserPermission::SettingsReinstall, $server))
                ->requiresConfirmation()
                ->modalHeading('Reinstall ' . $server->name . '?')
                ->modalDescription("The server stops, and its game's installer runs again with the settings on this page. Your worlds and files stay.")
                ->modalSubmitActionLabel('Reinstall')
                ->action(function (ReinstallServerService $reinstall) use ($server) {
                    try {
                        $reinstall->handle($server);
                    } catch (Exception $exception) {
                        report($exception);

                        Notification::make()->title('The reinstall did not start')->body($exception->getMessage())->danger()->send();

                        return;
                    }

                    Activity::event('server:settings.reinstall')->log();

                    Notification::make()->title('Reinstalling')->success()->send();

                    $this->redirect(Console::getUrl());
                }),
        ];
    }
}
