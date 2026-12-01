<?php

namespace App\Http\Middleware;

use App\Services\GardeCloture;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEC-R10-001 (contrôle T400 R2) — `ability:mobile` accepte aussi un jeton « * » (Sanctum : `can()` vrai
 * pour tout). Sur les routes sensibles réservées à l'application (gestion des membres, sites, supervision),
 * seul un canal humain passe : session web/PWA ou jeton dont les capacités valent EXACTEMENT ['mobile'].
 */
class JetonMobileStrict
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(GardeCloture::canalHumain($request->user()), 403, GardeCloture::MESSAGE_GESTION);

        return $next($request);
    }
}
