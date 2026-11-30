<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // DESIGN-3011 : l'interface web est rédigée en français, dates comprises.
        // La préférence de langue (users.locale) est lue par l'application mobile via l'API.
        App::setLocale('fr');
        return $next($request);
    }
}
