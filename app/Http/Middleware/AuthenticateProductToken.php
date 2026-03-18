<?php

namespace App\Http\Middleware;

use App\Models\Product;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateProductToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['error' => 'Missing API token.'], 401);
        }

        $product = Product::findByToken($token);

        if (! $product) {
            return response()->json(['error' => 'Invalid or inactive API token.'], 401);
        }

        $request->attributes->set('product', $product);

        return $next($request);
    }
}
