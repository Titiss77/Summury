<?php

declare(strict_types=1);

namespace App\Filters;

use App\Libraries\MaintenanceModePolicy;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

final class MaintenanceMode implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $enabled = filter_var(env('MAINTENANCE_MODE', false), FILTER_VALIDATE_BOOLEAN);
        $path = (string) $request->getUri()->getPath();

        $isPrivileged = false;
        if ($enabled && !is_cli()) {
            try {
                helper('auth');

                if (auth()->loggedIn()) {
                    $user = auth()->user();
                    $isPrivileged = $user !== null && $user->inGroup('admin', 'superadmin');
                }
            } catch (Throwable $exception) {
                // En cas d'échec de lecture de la session, l'accès reste bloqué.
                log_message('warning', '[Maintenance] Vérification du rôle administrateur impossible : {message}', [
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        if (!MaintenanceModePolicy::shouldBlock($enabled, is_cli(), $isPrivileged, $path)) {
            return null;
        }

        $message = trim((string) env(
            'MAINTENANCE_MESSAGE',
            'Summury est temporairement indisponible. Nous effectuons une maintenance afin d’améliorer le service.'
        ));

        if ($message === '') {
            $message = 'Summury est temporairement indisponible. Nous effectuons une maintenance afin d’améliorer le service.';
        }

        $retryAfter = (int) env('MAINTENANCE_RETRY_AFTER', 3600);
        $retryAfter = max(60, min($retryAfter, 86400));

        $response = service('response')
            ->setStatusCode(503)
            ->setHeader('Retry-After', (string) $retryAfter)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow');

        $accept = strtolower($request->getHeaderLine('Accept'));
        $requestedWith = strtolower($request->getHeaderLine('X-Requested-With'));

        if (str_contains($accept, 'application/json') || $requestedWith === 'xmlhttprequest') {
            return $response->setJSON([
                'status' => 503,
                'error' => 'maintenance',
                'message' => $message,
                'retry_after' => $retryAfter,
            ]);
        }

        return $response->setBody(view('maintenance', [
            'maintenanceMessage' => $message,
        ]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
    }
}
