<?php

namespace Novius\LaravelFilamentPageManager\Tests\Fixtures;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Route;
use Novius\LaravelFilamentPageManager\Contracts\HasFields;
use Novius\LaravelFilamentPageManager\Contracts\Special;
use Novius\LaravelFilamentPageManager\Traits\IsSpecialPage;

/**
 * A special page with its own fields: the path of its sub-route, chosen in each page, and a date.
 */
class LoginPage implements HasFields, Special
{
    use IsSpecialPage;

    public function key(): string
    {
        return 'login';
    }

    public function name(): string
    {
        return 'Login';
    }

    public function fields(): array
    {
        return [
            TextInput::make('extras.special.forgot_password')
                ->default('forgot-password')
                ->required(),
            DatePicker::make('extras.special.opened_on'),
        ];
    }

    public function casts(): array
    {
        return [
            'special.opened_on' => 'date',
        ];
    }

    public function routes(): void
    {
        $path = $this->page()?->extras?->get('special.forgot_password');
        if ($path !== null) {
            $this->addRouteGet($path, static fn () => 'forgot password', 'page-manager.login.forgot-password');
        }
    }
}
