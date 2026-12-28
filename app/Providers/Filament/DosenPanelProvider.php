<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\CustomLogin;
use App\Filament\DosenDashboard;
use App\Filament\DosenGlobalSearchProvider;
use App\Filament\EditBiodataDosen;
use App\Filament\Resources\AbsensiResource;
use App\Filament\Resources\JadwalLabResource;
use App\Filament\Resources\KelasResource;
use App\Filament\Resources\ModulResource;
use App\Filament\Resources\NilaiResource;
use App\Filament\Resources\PertemuanResource;
use App\Filament\Resources\TugasResource;
use App\Support\ProfileMenu;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class DosenPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dosen')
            ->path('dosen')
            ->sidebarCollapsibleOnDesktop()
            ->login(fn () => redirect('/'))
            // ->login(fn () => redirect()->route('login'))
            ->authGuard('dosen')
            ->globalSearch(DosenGlobalSearchProvider::class)
            ->profile(EditBiodataDosen::class, isSimple: false)
            ->userMenuItems(['profile' => ProfileMenu::make()])
            ->navigationItems([
                NavigationItem::make('Edit Biodata')
                    ->icon('heroicon-o-user-circle')
                    ->sort(-1)
                    ->url(fn (): string => EditBiodataDosen::getUrl(panel: 'dosen'))
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.dosen.auth.profile')),
            ])
            ->brandName('Lab Komputer UKRI — Dosen')
            ->brandLogo(fn () => request()->routeIs('filament.dosen.auth.login') || request()->is('dosen/login')
                ? new HtmlString('<img src="' . e(asset('image/ukri_logo.png')) . '" alt="Logo UKRI" class="h-20 w-auto">')
                : view('filament.resources.absensi-resource.logoAbs'))
            ->brandLogoHeight(fn () => request()->is('dosen/login') || request()->routeIs('filament.dosen.auth.login') ? '5rem' : '2rem')
            ->colors([
                'primary' => Color::Red,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('
                    <style>
                        /* Topbar */
                        .fi-topbar nav {
                            background-color: #971010 !important;
                            backdrop-filter: none !important;
                        }

                        .fi-topbar nav .fi-icon-btn,
                        .fi-topbar nav .fi-topbar-item-label {
                            color: white !important;
                        }

                        /* Bagian atas sidebar (header/brand) */
                        .fi-sidebar-header {
                            background-color: #971010 !important;
                            backdrop-filter: none !important;
                            box-shadow: none !important;
                        }

                        .dark .fi-sidebar-header {
                            background-color: #971010 !important;
                        }

                        /* Teks brand & tombol collapse jadi putih */
                        .fi-sidebar-header .fi-logo,
                        .fi-sidebar-header a,
                        .fi-sidebar-header .fi-icon-btn {
                            color: white !important;
                        }

                        /* Background Login & layout penuh tanpa scroll */
                        .fi-simple-layout {
                            background-image: linear-gradient(rgba(75, 85, 99, 0.54), rgba(75, 85, 99, 0.54)), url("' . asset('image/bg-ukri.jpg') . '") !important;
                            background-size: cover !important;
                            background-position: center !important;
                            background-repeat: no-repeat !important;
                            display: flex !important;
                            align-items: center !important;
                            justify-content: center !important;
                            overflow: hidden !important;
                        }

                        /* Menghilangkan kartu/box putih pada form login */
                        .fi-simple-main {
                            background: transparent !important;
                            box-shadow: none !important;
                            --tw-ring-shadow: 0 0 #0000 !important;
                            --tw-ring-color: transparent !important;
                            backdrop-filter: none !important;
                        }

                        .fi-simple-main label,
                        .fi-simple-main label span,
                        .fi-simple-main .fi-fo-field-wrp-label span,
                        .fi-simple-main .fi-logo,
                        .fi-simple-header-heading {
                            color: white !important;
                            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.8);
                        }
                    </style>
                '),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => Blade::render('
                    <script>
                        document.addEventListener("DOMContentLoaded", () => {
                            const headings = document.querySelectorAll("h2, h1, span, p");
                            headings.forEach(el => {
                                if (el.textContent.trim() === "Sign in") {
                                    el.textContent = "Lab Komputer UKRI";
                                }
                            });
                        });
                    </script>
                ')
            )
            ->discoverResources(in: app_path('Filament/Dosen/Resources'), for: 'App\\Filament\\Dosen\\Resources')
            ->discoverPages(in: app_path('Filament/Dosen/Pages'), for: 'App\\Filament\\Dosen\\Pages')
            ->pages([
                DosenDashboard::class,
            ])
            ->resources([
                AbsensiResource::class,
                KelasResource::class,
                ModulResource::class,
                NilaiResource::class,
                PertemuanResource::class,
                TugasResource::class,
                JadwalLabResource::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Dosen/Widgets'), for: 'App\\Filament\\Dosen\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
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