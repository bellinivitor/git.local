<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class LocalOnly
{
    /** @param Closure(Request):Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $url = rtrim((string) config('app.url'), '/');
        abort_unless(app()->environment('local', 'testing')
            && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1', '::ffff:127.0.0.1'], true)
            && $request->getSchemeAndHttpHost() === $url
            && ! $request->headers->has('Forwarded')
            && ! $request->headers->has('X-Forwarded-For'), 403);

        if ($request->is('api/*')) {
            abort_unless($request->headers->get('X-Branch') === 'local'
                && $request->headers->get('Origin', $url) === $url
                && $request->headers->get('Sec-Fetch-Site', 'same-origin') === 'same-origin'
                && ($request->isMethodSafe() || ($request->isJson() && $request->headers->get('Origin') === $url)), 403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'");

        return $response;
    }
}
