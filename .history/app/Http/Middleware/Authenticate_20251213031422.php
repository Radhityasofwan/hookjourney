<?php

namespace App\Http\Middleware;

use App\Models\Merchant;
use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    protected function redirectTo($request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }

        $m = $request->route('merchant');
        $slug = $m instanceof Merchant ? $m->slug : (is_string($m) ? $m : null);

        return $slug ? "/{$slug}/login" : "/login";
    }
}
