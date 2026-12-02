<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\SetLocale;
use Filament\Http\Middleware\Authenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;
// Middleware para la autenticación de usuarios en Laravel
use App\Http\Middleware\SetPermissionsTeamId;
use Filament\Actions\Action;
use Filament\Navigation\NavigationItem;


class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            //->brandName('Aplicación de Registro (SuperAdmin)')
            ->brandLogoHeight('auto')
            ->brandLogo(fn() => new HtmlString(
                request()->routeIs('filament.admin.auth.*')
                    ? '<img src="' . asset('img/admin_logo.png') . '" style="max-width: 260px; width: 100%; height: auto;" alt="Logo Login">'
                    : '<img src="' . asset('img/admin_logo.png') . '" style="max-width: 120px; width: 100%;margin:auto; height: auto;" alt="Logo Panel">'
            ))

            ->globalSearch(false) // Provisionalmente deshabilita la búsqueda global
            ->login()
            ->colors([
                'danger' => Color::Red,
                'gray' => Color::Zinc,
                'info' => Color::Cyan,
                'primary' => Color::Indigo,
                'success' => Color::Green,
                'warning' => Color::Amber,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            // Método que renderiza todos los widgets dentro de App\Filament\Widgets
            ->discoverWidgets(in: app_path('Filament/Widgets/Admin'), for: 'App\Filament\Widgets\Admin')
            ->widgets([
                // AccountWidget::class,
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

                // Middleware de Cambio de Idioma
                SetLocale::class,

            ])
            ->authMiddleware([
                Authenticate::class,
                // Agrega el middleware personalizado para establecer el team_id en los permisos del usuario
                SetPermissionsTeamId::class,
                EnsureUserIsSuperAdmin::class,
            ], isPersistent: true)


            ->navigationGroups([
                NavigationGroup::make(fn() => traduct('navigation.multitenancy'))
                    ->collapsed(true),
                NavigationGroup::make(fn() => traduct('navigation.access_control'))
                    ->collapsed(true),
                NavigationGroup::make(fn() => traduct('navigation.administration'))
                    ->collapsed(true),

            ])
            ->navigationItems([
                NavigationItem::make('Pulse')
                    ->label(Lang::get('fields.monitoring'))
                    ->icon('heroicon-o-chart-bar')
                    ->url('/pulse', shouldOpenInNewTab: false)
                    ->visible(fn() => auth()->user()?->isSuperAdmin())
                    ->sort(100),
            ])

            ->userMenuItems([
                'toggle_lang' => Action::make('toggle_lang')
                    ->label(fn() => app()->getLocale() === 'es' ? 'Switch to English' : 'Cambiar a Español')
                    ->icon('heroicon-o-language')
                    ->url(fn() => route('lang.switch', app()->getLocale() === 'es' ? 'en' : 'es')),
            ]);
    }
}
