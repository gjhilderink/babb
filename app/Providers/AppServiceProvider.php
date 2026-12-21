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
        // Dag- en maandnamen (translatedFormat) in de taal van de app, standaard Nederlands.
        Carbon::setLocale(config('app.locale'));

        // @acl('members.manage') ... @endacl
        Blade::if('acl', fn (string $permission) => AclService::allowed($permission));
    }
}
