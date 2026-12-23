<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use App\Filament\Support\ServiceHub;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        $this->app->bind(\Filament\Notifications\Auth\ResetPassword::class,
            fn ($app, $params) => (new \Filament\Notifications\Auth\ResetPassword($params['token']))->onConnection('sync')
        );
        Filament::serving(function () {
            foreach (['pages/auth/login', 'pages/auth/edit-profile'] as $group) {
                app('translator')->load('filament-panels', $group, app()->getLocale());
            }
            app('translator')->addLines([
                'pages/auth/login.actions.request_password_reset.label' => 'Забравена парола?',
                'pages/auth/edit-profile.heading' => 'Настройки на профила',
                'pages/auth/edit-profile.title' => 'Настройки на профила',
            ], app()->getLocale(), 'filament-panels');
        });

        // Услуги → one entry per service from the database (needs a request, so not in panel()).
        Filament::serving(function () {
            Filament::getCurrentPanel()?->navigationItems(ServiceHub::navigationItems());
        });
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->passwordReset(\App\Filament\Auth\RequestReset::class)
            ->profile(\App\Filament\Auth\Profile::class)
            ->userMenuItems([
                'profile' => \Filament\Navigation\MenuItem::make()
                    ->label(fn () => Filament::auth()->user()?->name.' - Настройки на профила'),
            ])
            ->databaseTransactions()
            ->brandName('Take Two Studio 1603')
            ->sidebarFullyCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            // Daily work first, then one page per service, then the rest; settings start collapsed.
            ->navigationGroups([
                NavigationGroup::make('Работа'),
                NavigationGroup::make('Финанси'),
                NavigationGroup::make('Услуги'),
                NavigationGroup::make('Съдържание'),
                NavigationGroup::make('Маркетинг'),
                NavigationGroup::make('Настройки')->collapsed(),
            ])
            ->navigationItems([
                NavigationItem::make('Към сайта')
                    ->url('/')
                    ->icon('heroicon-o-home')
                    ->openUrlInNewTab(),
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
