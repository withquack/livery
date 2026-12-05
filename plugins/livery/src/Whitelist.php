<?php

namespace QuackHost\Livery;

use App\Enums\SubuserPermission;
use App\Extensions\Features\FeatureSchemaInterface;
use App\Facades\Activity;
use App\Models\Server;
use App\Models\User;
use Exception;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;

/**
 * A player turned away by a Minecraft server's whitelist, offered in at the console. Minecraft turns the whitelist on
 * for every new server (26.3's own default), so a new server's owner is turned away on their first join, and Pelican
 * said nothing of why. Now, while the console is open, the line that says so asks whether to let that player in by
 * name or to turn the whitelist off, which is what the owner would otherwise type there.
 *
 * Wings watches the console for the line and the console page opens this with the player's name read from it
 * (ServerConsolePage::mountFeature). Features registers it, for every egg that asks for Minecraft's EULA.
 */
class Whitelist implements FeatureSchemaInterface
{
    /**
     * Paper's words, then Minecraft's own. Only the "lost connection" line of the two a refusal prints, so it is asked
     * once.
     *
     * @return string[]
     */
    public function getListeners(): array
    {
        return [
            'lost connection: you are not whitelisted on this server',
            'lost connection: you are not white-listed on this server',
        ];
    }

    public function getId(): string
    {
        return 'whitelist';
    }

    /** Who may type in the console, as letting a player in is a command typed there. */
    public function authorize(User $user, Server $server): bool
    {
        return $user->can(SubuserPermission::ControlConsole, $server);
    }

    /**
     * The player's name in a console line that turns them away, or null when it cannot be read as one. Java names are
     * letters, digits and "_"; a Bedrock player through Geyser starts with ".". Only such a name goes into a command.
     */
    public static function player(string $line): ?string
    {
        $line = preg_replace('/\e\[[0-9;?]*[A-Za-z]/', '', $line);

        if (preg_match('/(?:^|\s)(\.?\w{1,32})(?: \([^)]*\))? lost connection: you are not white-?listed/i', $line, $match)) {
            return $match[1];
        }

        return null;
    }

    public function getAction(): Action
    {
        $player = fn (array $arguments): ?string => $arguments['player'] ?? null;

        return Action::make($this->getId())
            ->requiresConfirmation()
            ->modalWidth(Width::TwoExtraLarge)
            ->modalIcon(null)
            ->modalHeading(fn (array $arguments) => $player($arguments) ? "Let {$player($arguments)} in?" : 'Someone was turned away')
            ->modalDescription(function (array $arguments) use ($player) {
                $who = $player($arguments) ?? 'A player';
                $server = Filament::getTenant()?->name ?? 'the server';

                return "{$who} tried to join and was turned away: only the players on the whitelist can join {$server}. Minecraft turns the whitelist on for every new server.";
            })
            ->modalSubmitActionLabel(fn (array $arguments) => $player($arguments) ? "Let {$player($arguments)} in" : 'Turn the whitelist off')
            ->extraModalFooterActions(fn (Action $action, array $arguments) => $player($arguments)
                ? [$action->makeModalSubmitAction('whitelistOff', ['off' => true])->label('Turn the whitelist off')]
                : [])
            ->modalCancelActionLabel('Not now')
            ->action(function (array $arguments) use ($player) {
                /** @var Server $server */
                $server = Filament::getTenant();
                $name = $player($arguments);
                $command = $name && empty($arguments['off']) ? "whitelist add {$name}" : 'whitelist off';

                try {
                    $server->send($command);

                    Activity::event('server:console.command')
                        ->property('command', $command)
                        ->log();
                } catch (Exception) {
                    Notification::make()
                        ->title('The server did not answer')
                        ->body("Type {$command} in the console once it is running.")
                        ->danger()
                        ->send();
                }
            });
    }
}
