<?php

namespace App\Providers;

use App\Services\AclService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Dag- en maandnamen (translatedFormat) altijd in het Nederlands, ook als de
        // .env op de server nog APP_LOCALE=en uit het standaard-Laravel-sjabloon heeft.
        Carbon::setLocale('nl');

        // @acl('members.manage') ... @endacl
        Blade::if('acl', fn (string $permission) => AclService::allowed($permission));
    }
}
