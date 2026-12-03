<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class AssignRequestId
{
    /**
     * Give the request an ID that every log entry and queued job carries, and
     * hand it back to the client so a reported error can be found in the logs.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = Str::uuid()->toString();

        Context::add('request_id', $requestId);

        $response = $next($request);

        $response->headers->set('Request-Id', $requestId);

        return $response;
    }
}
