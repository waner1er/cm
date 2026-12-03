<?php

namespace App\Http\Middleware;

use App\Support\SessionEnfant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnfantConnecte
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $enfant = SessionEnfant::enfant($request);

        if ($enfant === null) {
            SessionEnfant::deconnecter();

            return redirect()->route('enfant.profils');
        }

        $request->attributes->set('enfant', $enfant);

        return $next($request);
    }
}
