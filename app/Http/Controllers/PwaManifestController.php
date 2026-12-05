<?php

namespace App\Http\Controllers;

use App\Services\PwaBrandingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Manifest do PWA resolvido pelo host: no dominio personalizado de
 * um tenant o app instalavel leva o nome, as cores e a logo da
 * empresa; nos demais dominios vale a marca DeClass. Substitui o
 * arquivo estatico public/manifest.webmanifest (removido no mesmo
 * commit — enquanto existir, o Apache o serve antes do Laravel).
 */
class PwaManifestController extends Controller
{
    public function __invoke(Request $request, PwaBrandingService $branding): Response
    {
        $manifest = $branding->manifestParaHost($request->getHost());

        return response(
            json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            200,
            [
                'Content-Type' => 'application/manifest+json',
                'Cache-Control' => 'public, max-age=300',
            ]
        );
    }
}
