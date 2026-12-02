<?php

namespace App\Http\Middleware;

use App\Services\AclService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gebruik: acl:recht            → dit recht is altijd vereist
 *          acl:inzien,beheren   → GET/HEAD vereist "inzien", overige methodes "beheren"
 */
class AclMiddleware
{
    public function handle(Request $request, Closure $next, string $view, ?string $manage = null): Response
    {
        $permission = ($manage !== null && !$request->isMethodSafe()) ? $manage : $view;

        abort_unless(AclService::allowed($permission), 403, 'Geen toegang.');

        return $next($request);
    }
}
