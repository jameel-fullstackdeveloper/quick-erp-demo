<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\IpWhitelist;
use Symfony\Component\HttpFoundation\Response;

class RestrictIP
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */



    public function handle(Request $request, Closure $next): Response
    {
          // Fetch allowed IPs from the database
     $allowedIps = IpWhitelist::pluck('ip_address')->toArray();  // Retrieve IPs as an array


     // Add localhost (IPv4 and IPv6) to the allowed IPs
    // $allowedIps[] = '127.0.0.1';
     //$allowedIps[] = '::1';

       // Check if the request IP is in the allowed list
       if (!in_array($request->ip(), $allowedIps)) {
            return response()->view('errors.ip-blocked', [
                'ip' => $request->ip()
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
