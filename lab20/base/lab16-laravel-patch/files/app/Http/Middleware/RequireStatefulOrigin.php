<?php

namespace App\Http\Middleware;

use App\Http\Problems\Problem;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Symfony\Component\HttpFoundation\Response;

class RequireStatefulOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! EnsureFrontendRequestsAreStateful::fromFrontend($request)) {
            return Problem::response(403, null, 'endpoint นี้รับเฉพาะคำขอจากหน้าเว็บของแอป (ต้องมี Origin ที่อนุญาต); ใช้ Bearer token สำหรับเครื่องมืออื่น');
        }

        return $next($request);
    }
}
