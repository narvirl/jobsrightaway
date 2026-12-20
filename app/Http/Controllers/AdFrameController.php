<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Serves one Adsterra banner as a tiny same-origin page that ad slots load in an iframe.
 *
 * Adsterra's banner code runs synchronously and reads a global `atOptions`, so putting it
 * straight into our pages would block rendering and clash when several banners share a page.
 * Inside its own frame each banner stays isolated and loads after the page itself.
 */
class AdFrameController extends Controller
{
    public function __invoke(string $size): Response
    {
        $key = config("ads.adsterra.keys.{$size}");

        abort_unless(config('ads.provider') === 'adsterra' && filled($key), 404);

        [$width, $height] = array_map('intval', explode('x', $size));

        return response()
            ->view('ads.adsterra-frame', [
                'key' => $key,
                'scriptUrl' => str_replace('{key}', rawurlencode($key), config('ads.adsterra.script_url')),
                'width' => $width,
                'height' => $height,
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'public, max-age=3600');
    }
}
