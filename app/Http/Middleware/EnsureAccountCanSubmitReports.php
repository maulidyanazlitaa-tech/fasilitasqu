<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountCanSubmitReports
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user->account_status !== 'approved') {
            $status = $user->account_status === 'rejected'
                ? 'account-rejected'
                : 'account-pending';

            return redirect()
                ->route('dashboard.masyarakat')
                ->with('status', $status);
        }

        return $next($request);
    }
}
