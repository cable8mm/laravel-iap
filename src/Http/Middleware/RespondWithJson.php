<?php

declare(strict_types=1);

namespace Cable8mm\LaravelIap\Http\Middleware;

use Cable8mm\LaravelIap\Enums\ErrorCode;
use Cable8mm\LaravelIap\Exceptions\IapException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives the Client App a JSON error even when the authentication middleware
 * of the Host Application would redirect to a login page.
 */
final class RespondWithJson
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        $response = $next($request);

        if ($response->getStatusCode() === 401) {
            return (new IapException(ErrorCode::Unauthenticated, 'Unauthenticated.'))->render();
        }

        return $response;
    }
}
