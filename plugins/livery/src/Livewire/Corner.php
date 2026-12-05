<?php

namespace QuackHost\Livery\Livewire;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Livewire\Concerns\HasUserMenu;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The page's top right corner once someone is logged in: Fly home, then their account, where quack.host has its Log in
 * button. The goose and the name head the list down the left, so of Filament's bar along the top this is all QuackPlane
 * keeps. A component of its own, as Filament's bar is, because the account menu's items are read from the component
 * that draws it.
 */
class Corner extends Component implements HasActions, HasSchemas
{
    use HasUserMenu;
    use InteractsWithActions;
    use InteractsWithSchemas;

    /** Saving the account dispatches this, so a new name shows here at once. */
    #[On('refresh-topbar')]
    public function refresh(): void {}

    public function render(): View
    {
        return view('livery::corner');
    }
}
