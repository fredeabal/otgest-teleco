<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class ThrottleFilter implements FilterInterface
{
    /**
     * Aplica limitación de tasa usando el Throttler nativo de CodeIgniter 4.
     *
     * Uso en rutas: 'filter' => 'throttle:<bucket>,<capacidad>,<segundos>'
     * Ejemplo:      'filter' => 'throttle:geocode,30,60'
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $bucket   = isset($arguments[0]) && trim((string) $arguments[0]) !== '' ? trim((string) $arguments[0]) : 'default';
        $capacity = isset($arguments[1]) ? max(1, (int) $arguments[1]) : 60;
        $seconds  = isset($arguments[2]) ? max(1, (int) $arguments[2]) : 60;

        $actorKey = 'ip:' . $request->getIPAddress();
        if (function_exists('auth')) {
            try {
                if (auth()->loggedIn() && auth()->id() !== null) {
                    $actorKey = 'u:' . (int) auth()->id();
                }
            } catch (\Throwable $e) {
                // Fallback a IP si auth no está disponible
            }
        }

        $throttler = Services::throttler();
        $key       = 'throttle_' . md5($bucket . '|' . $actorKey);

        if ($throttler->check($key, $capacity, $seconds) === false) {
            $retryAfter = max(1, (int) $throttler->getTokenTime());
            $response   = Services::response()
                ->setStatusCode(429)
                ->setHeader('Retry-After', (string) $retryAfter);

            $accept = strtolower((string) $request->getHeaderLine('Accept'));
            $isAjax = method_exists($request, 'isAJAX') && $request->isAJAX();

            if ($isAjax || str_contains($accept, 'application/json') || in_array($bucket, ['geocode', 'check_numero'], true)) {
                return $response->setJSON([
                    'error'       => 'Demasiadas solicitudes. Inténtalo de nuevo en unos segundos.',
                    'retry_after' => $retryAfter,
                ]);
            }

            return $response->setBody('Demasiadas solicitudes. Inténtalo de nuevo en unos segundos.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
