<?php

namespace App\Http\Controllers;

use App\Models\Drawing;
use App\Support\SessionEnfant;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sert le PNG d'un dessin libre, rangé sur le disque privé : seulement à l'enfant qui l'a dessiné
 * (session PIN) ou à son parent (connecté à son espace).
 */
class ImageDessinController extends Controller
{
    public function __invoke(Request $request, Drawing $drawing): Response
    {
        $enfant = $drawing->enfant();
        $autorise = $request->user()?->id === $enfant->user_id || SessionEnfant::enfant($request)?->id === $enfant->id;

        abort_unless($autorise, 404);

        $contenu = $drawing->contenu() ?? abort(404);

        return response($contenu, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
