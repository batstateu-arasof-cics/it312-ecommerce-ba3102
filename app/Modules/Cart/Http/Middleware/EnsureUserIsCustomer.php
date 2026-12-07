<?php

namespace App\Modules\Cart\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->isAdmin(), 403, 'Cart and wishlist are for customers only.');

        return $next($request);
    }
}
