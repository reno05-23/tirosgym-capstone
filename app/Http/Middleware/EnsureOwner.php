<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menu keuangan sensitif & pengaturan hanya untuk role Owner. */
class EnsureOwner
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isOwner(), 403, 'Halaman ini hanya bisa dibuka oleh Owner.');

        return $next($request);
    }
}
