<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * L'administration n'existe que pour les administrateurs : pour tout autre
 * compte, 404 (une 403 dirait qu'il y a quelque chose à voir).
 */
class EstAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->is_admin, 404);

        return $next($request);
    }
}
