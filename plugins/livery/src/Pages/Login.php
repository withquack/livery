<?php

namespace QuackHost\Livery\Pages;

use App\Filament\Pages\Auth\Login as PelicanLogin;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Pelican's login page in QuackHost's words and order. It is "Log in", as the account menu on quack.host says it. Both
 * fields are needed, so neither is marked. The main action comes straight under the fields, a passkey, which Pelican
 * offers over HTTPS, is the second action under it, and the way to a new password is a link under both, not squeezed
 * onto the password's label.
 */
class Login extends PelicanLogin
{
    public function getTitle(): string|Htmlable
    {
        return 'Log in';
    }

    public function getHeading(): string|Htmlable|null
    {
        return filled($this->userUndertakingMultiFactorAuthentication) ? parent::getHeading() : 'Log in';
    }

    /**
     * The field says it is a username, so a password manager fills it and the browser offers saved logins, not every
     * line ever typed into a text box: Pelican marks it "on", which Firefox answers with its whole form history.
     */
    protected function getLoginFormComponent(): Component
    {
        return parent::getLoginFormComponent()->label('Username or email')->markAsRequired(false)->autocomplete('username');
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()->markAsRequired(false)->hint(null);
    }

    protected function getPasskeyFormComponent(): Component
    {
        return Actions::make([])->hidden();
    }

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()->label('Log in');
    }

    protected function getFormActions(): array
    {
        return [
            ...parent::getFormActions(),
            Action::make('passkey')
                ->label('Log in with a passkey')
                ->color('gray')
                ->outlined()
                ->alpineClickHandler('window.authenticateWithPasskey()')
                ->extraAttributes(['type' => 'button'])
                ->hidden(fn () => !$this->request->isSecure()),
            Action::make('request_password_reset')
                ->label('Forgot your password?')
                ->link()
                ->url(fn () => filament()->getRequestPasswordResetUrl())
                ->visible(fn () => filament()->hasPasswordReset()),
        ];
    }
}
