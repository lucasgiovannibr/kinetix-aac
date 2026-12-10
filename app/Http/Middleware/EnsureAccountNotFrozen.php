<?php

namespace App\Http\Middleware;

use App\Models\AccountFreeze;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Barra ações de valor (compra, lance, resgate de código, troca de e-mail, exclusões) de conta congelada para análise,
 * em qualquer nível de congelamento. O jogador volta para a página da conta, onde vê o aviso e o ticket da análise.
 */
class EnsureAccountNotFrozen
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && AccountFreeze::activeFor((int) $request->user()->id)) {
            return redirect()->route('account')
                ->with('status', 'Sua conta está em análise pela equipe. Esta ação fica bloqueada até a análise terminar.');
        }

        return $next($request);
    }
}
