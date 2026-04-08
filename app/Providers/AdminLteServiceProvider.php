<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use JeroenNoten\LaravelAdminLte\Menu\Builder;
use Illuminate\Contracts\Events\Dispatcher;
use JeroenNoten\LaravelAdminLte\Events\BuildingMenu;

class AdminLteServiceProvider extends ServiceProvider
{
    public function boot(Dispatcher $events)
    {


//        View::composer('*', function ($view) {
//            $adminlte = app('admin_lte');
//            $view->with('adminlte', $adminlte);
//        });

        $events->listen(BuildingMenu::class, function (BuildingMenu $event) {
            $event->menu->add([
                'text' => 'Dashboard',
                'route' => 'dashboard',
                'icon' => 'fas fa-tachometer-alt',
                'active' => ['dashboard'],
            ]);

            $event->menu->add([
                'text' => 'Campaigns',
                'icon' => 'fas fa-rocket',
                'submenu' => [
                    [
                        'text' => 'All Campaigns',
                        'route' => 'campaigns.index',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Create New',
                        'route' => 'campaigns.create',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Running',
                        'route' => 'campaigns.running',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Scheduled',
                        'route' => 'campaigns.scheduled',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Completed',
                        'route' => 'campaigns.completed',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'text' => 'Bloggers',
                'icon' => 'fas fa-users',
                'submenu' => [
                    [
                        'text' => 'All Bloggers',
                        'route' => 'bloggers.index',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Add New Blogger',
                        'route' => 'bloggers.create',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Import CSV',
                        'route' => 'bloggers.import',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Blacklisted',
                        'route' => 'bloggers.blacklisted',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'text' => 'Email Templates',
                'icon' => 'fas fa-envelope',
                'submenu' => [
                    [
                        'text' => 'All Templates',
                        'route' => 'templates.index',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Create Template',
                        'route' => 'templates.create',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Categories',
                        'route' => 'templates.categories',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'text' => 'Price Quotes',
                'icon' => 'fas fa-dollar-sign',
                'submenu' => [
                    [
                        'text' => 'All Quotes',
                        'route' => 'quotes.index',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Verified',
                        'route' => 'quotes.verified',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Unverified',
                        'route' => 'quotes.unverified',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Reports',
                        'route' => 'quotes.reports',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'text' => 'Gmail Accounts',
                'icon' => 'fab fa-google',
                'submenu' => [
                    [
                        'text' => 'All Accounts',
                        'route' => 'gmail.accounts.index',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Connect Account',
                        'route' => 'gmail.accounts.create',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Health Status',
                        'route' => 'gmail.accounts.health',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'text' => 'Reports',
                'icon' => 'fas fa-chart-bar',
                'submenu' => [
                    [
                        'text' => 'Dashboard',
                        'route' => 'reports.dashboard',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Campaign Analytics',
                        'route' => 'reports.campaigns',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Blogger Insights',
                        'route' => 'reports.bloggers',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Email Performance',
                        'route' => 'reports.email',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'text' => 'Settings',
                'icon' => 'fas fa-cog',
                'submenu' => [
                    [
                        'text' => 'General',
                        'route' => 'settings.general',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Email Settings',
                        'route' => 'settings.email',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'Limits & Quotas',
                        'route' => 'settings.limits',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'User Management',
                        'route' => 'settings.users',
                        'icon' => 'far fa-circle',
                    ],
                    [
                        'text' => 'API Keys',
                        'route' => 'settings.api',
                        'icon' => 'far fa-circle',
                    ],
                ],
            ]);

            $event->menu->add([
                'header' => 'SUPPORT',
            ]);

            $event->menu->add([
                'text' => 'Documentation',
                'route' => 'docs',
                'icon' => 'fas fa-book',
            ]);

            $event->menu->add([
                'text' => 'Help & Support',
                'route' => 'help',
                'icon' => 'fas fa-question-circle',
            ]);
        });


    }

    public function register()
    {
    }

}
