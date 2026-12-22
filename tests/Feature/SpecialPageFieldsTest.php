<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Novius\LaravelFilamentPageManager\Facades\PageManager;
use Novius\LaravelFilamentPageManager\Filament\Resources\Pages\Pages\CreatePage;
use Novius\LaravelFilamentPageManager\Models\Page;
use Novius\LaravelFilamentPageManager\Services\PageManagerService;
use Novius\LaravelFilamentPageManager\Templates\DefaultTemplate;
use Novius\LaravelFilamentPageManager\Tests\Fixtures\LoginPage;
use Novius\LaravelPublishable\Enums\PublicationStatus;
use Workbench\Database\Factories\UserFactory;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The locales installed by laravel-lang: those of the application, without lang directory
    config([
        'app.locale' => 'fr',
        'app.fallback_locale' => 'en',
        'laravel-filament-page-manager.locales' => ['fr', 'en'],
        'laravel-filament-page-manager.special' => [LoginPage::class],
    ]);
    app()->forgetInstance(PageManagerService::class);
    PageManager::clearResolvedInstances();
});

function loginPage(string $locale, string $slug, array $extras = [], PublicationStatus $status = PublicationStatus::published): Page
{
    $page = new Page;
    $page->forceFill([
        'title' => 'Login',
        'slug' => $slug,
        'locale' => $locale,
        'template' => new DefaultTemplate,
        'special' => new LoginPage,
        'publication_status' => $status,
        'extras' => $extras,
    ])->save();

    return $page;
}

it('casts the fields of the special page along with those of the template', function () {
    $page = loginPage('fr', 'connexion', ['special' => ['forgot_password' => 'mot-de-passe-oublie', 'opened_on' => '2026-12-22']]);

    expect($page->getExtrasCasts())->toHaveKey('special.opened_on', 'date')
        ->and($page->fresh()->extras->get('special.opened_on'))->toBeInstanceOf(Carbon::class);
});

it('gives the special page its published page in the current locale or the locale asked', function () {
    loginPage('fr', 'connexion');
    loginPage('en', 'login');

    $special = new LoginPage;
    app()->setLocale('en');

    expect($special->page()?->slug)->toBe('login')
        ->and($special->page('fr')?->slug)->toBe('connexion')
        ->and($special->page()?->slug)->toBe('login');
});

it('gives no page to a special page without published page in the locale', function () {
    loginPage('fr', 'connexion', status: PublicationStatus::draft);

    expect((new LoginPage)->page('fr'))->toBeNull();
});

it('registers the sub-routes of a special page from the fields of the page of each locale', function () {
    loginPage('fr', 'connexion', ['special' => ['forgot_password' => 'mot-de-passe-oublie']]);
    loginPage('en', 'login', ['special' => ['forgot_password' => 'forgot-password']]);

    foreach (['fr', 'en'] as $locale) {
        app()->setLocale($locale);
        Route::name($locale.'.')->group(fn () => (new LoginPage)->routes());
    }

    expect(Route::getRoutes()->match(Request::create('/connexion/mot-de-passe-oublie'))->getName())
        ->toBe('fr.page-manager.login.forgot-password')
        ->and(Route::getRoutes()->match(Request::create('/login/forgot-password'))->getName())
        ->toBe('en.page-manager.login.forgot-password');
});

describe('page form', function () {
    beforeEach(function () {
        $this->loadLaravelMigrations();
        $this->actingAs(UserFactory::new()->create());
    });

    it('shows the fields of the special page in a tab named after it, and saves them in the extras', function () {
        Livewire\Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Connexion',
                'slug' => 'connexion',
                'locale' => 'fr',
                'template' => 'default',
                'special' => 'login',
            ])
            ->tap(fn ($test) => expect($test->instance()->form->getComponent('special_tab', withHidden: true)?->getLabel())->toBe('Login'))
            ->assertFormFieldExists('special_tab.extras.special.forgot_password')
            ->assertFormSet(['extras.special.forgot_password' => 'forgot-password'])
            ->fillForm(['extras.special.forgot_password' => 'mot-de-passe-oublie'])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(Page::query()->sole()->extras->get('special.forgot_password'))->toBe('mot-de-passe-oublie');
    });

    it('hides the tab of the special page for a page without special page', function () {
        Livewire\Livewire::test(CreatePage::class)
            ->fillForm(['special' => null])
            ->assertFormFieldDoesNotExist('special_tab.extras.special.forgot_password');
    });
});
