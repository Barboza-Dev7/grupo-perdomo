<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PanelPage
{
    public static function render(Request $request, string $page, string $content, array $data = []): Response
    {
        $fragment = $request->header('HX-Request') === 'true';
        $response = response()->view($fragment ? $content : $page, $data);

        $response->setVary('HX-Request', false);
        $response->headers->set('Cache-Control', 'private, no-store');

        if ($fragment) {
            $response->headers->set('X-Panel-Fragment', 'true');
        }

        return $response;
    }
}
