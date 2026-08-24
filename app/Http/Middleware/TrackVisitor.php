<?php

namespace App\Http\Middleware;

use App\Models\Visitor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitor
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')) {
            // Pengunjung unik = kombinasi IP + tanggal; firstOrCreate
            // mencegah penumpukan data saat halaman di-refresh.
            Visitor::firstOrCreate([
                'ip_address' => (string) $request->ip(),
                'visited_date' => today()->toDateString(),
            ], [
                'user_agent' => (string) $request->userAgent(),
            ]);
        }

        return $next($request);
    }
}
