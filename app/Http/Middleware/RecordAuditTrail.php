<?php

namespace App\Http\Middleware;

use App\Support\AuditRecorder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordAuditTrail
{
    public function handle(Request $request, Closure $next): Response
    {
        $recorder = app(AuditRecorder::class);
        $recorder->start();

        $response = $next($request);

        $recorder->flush($request, $response);

        return $response;
    }
}
