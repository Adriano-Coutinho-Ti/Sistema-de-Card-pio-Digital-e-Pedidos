<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quem está com senha temporária só consegue definir a própria senha (e ler os termos). */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password
            && ! $request->is('primeiro-acesso', 'sair', 'termos', 'privacidade', 'preferencias-cookies')) {
            return redirect('/primeiro-acesso');
        }

        return $next($request);
    }
}
