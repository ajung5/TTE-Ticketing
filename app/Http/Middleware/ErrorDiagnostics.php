<?php

namespace App\Http\Middleware;

use App\Support\ErrorPages;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ErrorDiagnostics
{
    public function handle(Request $request, Closure $next): Response
    {
        ErrorPages::requestId($request);

        return ErrorPages::finish($next($request), $request);
    }
}
