<?php

namespace App\Providers\Filament;

// use App\Filament\Pages\Auth\CustomLogin;
use App\Filament\EditBiodataAdmin;
use App\Filament\Widgets\CustomAdminDashboard;
use App\Support\ProfileMenu;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->sidebarCollapsibleOnDesktop()
            ->id('admin')
            ->path('admin')
            ->profile(EditBiodataAdmin::class, isSimple: false)
            ->userMenuItems(['profile' => ProfileMenu::make()])
            ->navigationItems([
                NavigationItem::make('Edit Biodata')
                    ->icon('heroicon-o-user-circle')
                    ->sort(-1)
                    ->url(fn (): string => EditBiodataAdmin::getUrl(panel: 'admin'))
                    ->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.auth.profile')),
            ])
            ->login(fn () => redirect('/'))
            // ->login(fn () => redirect()->route('login'))
            // ->login(CustomLogin::class)
            // ->homeUrl('/admin')
            ->brandName("Lab. Komputer UKRI")
            ->brandLogo(fn () => request()->routeIs('filament.admin.auth.login')? asset('image/ukri_logo.png'): view('filament.admin.logo')
            )
            ->brandLogoHeight(fn () => request()->routeIs('filament.admin.auth.login') ? '5rem' : '2rem')
            ->darkModeBrandLogo(asset('image/ukri_logo.png'))
            ->colors([
                'primary' => Color::Red,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('
                    <style>
                        /* Topbar */
                        .fi-topbar nav {
                            background-color: #971010 !important; /* red-600 */
                            backdrop-filter: none !important;
                        }

                        .fi-topbar nav .fi-icon-btn,
                        .fi-topbar nav .fi-topbar-item-label{
                            color: white !important;
                        }

                        /* Bagian atas sidebar (header/brand) */
                        .fi-sidebar-header {
                            background-color: #971010 !important; /* red-600 */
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

                        /* Background Login / Simple Layout dengan Gradient */
                        /* Background Login murni dengan gambar */
                        .fi-simple-layout {
                            background-image: linear-gradient(rgba(75, 85, 99, 0.54), rgba(75, 85, 99, 0.54)), url("' . asset('image/bg-ukri.jpg') . '") !important;
                            background-size: cover !important;
                            background-position: center !important;
                            background-repeat: no-repeat !important;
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



                        /* Memastikan kontainer utama layout login mengisi penuh dan tidak membuat scroll */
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
                    </style>
                '),
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn (): string => Blade::render('
                    <script>
                        document.addEventListener("DOMContentLoaded", () => {
                            // Mencari heading / teks Sign in di halaman login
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
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Pages\Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                CustomAdminDashboard::class,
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