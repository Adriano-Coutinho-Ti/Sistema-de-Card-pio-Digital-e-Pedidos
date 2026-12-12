<?php

namespace App\Http\Middleware;

use App\Support\SecurityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePanelDev
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->is_platform_dev !== true) {
            SecurityLog::warning('Acesso negado ao painel da plataforma', $request);
            abort(403);
        }

        return $next($request);
    }
}
