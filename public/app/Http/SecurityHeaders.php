<?php
declare(strict_types=1);

namespace App\Http;

final class SecurityHeaders
{
    private const DEFAULT_CSP = "default-src 'none'; script-src 'self'; style-src 'self'; img-src 'self' data:; "
        . "font-src 'self'; connect-src 'self'; frame-src 'self' https://docs.google.com; form-action 'self'; "
        . "base-uri 'none'; frame-ancestors 'none'";

    public static function apply(Response $response, Request $request, int $hstsSeconds): Response
    {
        // A controller may set its own policy (the game player needs one); never override it.
        $response->headers += [
            'Content-Security-Policy' => self::DEFAULT_CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];
        if ($hstsSeconds > 0 && $request->isHttps()) {
            $response->headers['Strict-Transport-Security'] = 'max-age=' . $hstsSeconds;
        }
        return $response;
    }
}
