<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeAnnualDateFilter
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && $request->is('dashboard/*') && ! $request->ajax()
            && ! $request->routeIs('leave.single.*', 'leave.pending.*')) {
            $start = $request->session()->get('start_date', '');
            $end = $request->session()->get('end_date', '');
            if (preg_match('/^\d{4}-01-01$/', $start) && $end === substr($start, 0, 4).'-12-31') {
                $request->session()->put([
                    'start_date' => now()->startOfMonth()->toDateString(),
                    'end_date' => now()->endOfMonth()->toDateString(),
                ]);
                $request->session()->flash('annual_range_info', 'Zmieniono zakres dat na aktualny miesiąc. W tej zakładce wybór całego roku jest niedostępny.');
            }
        }

        return $next($request);
    }
}
