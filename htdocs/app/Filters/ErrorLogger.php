<?php

declare(strict_types=1);

namespace App\Filters;

use App\Libraries\BugReportLogger;
use App\Libraries\BugReportPolicy;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ErrorLogger implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null): void
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        $status = $response->getStatusCode();
        $path = (string) $request->getUri()->getPath();
        $method = strtoupper((string) $request->getMethod());
        $userAgent = (string) $request->getServer('HTTP_USER_AGENT');

        if (BugReportPolicy::shouldIgnoreHttpError($path, $method, $status, $userAgent)) {
            // Le signalement est écarté du centre, mais la requête reste traçable
            // dans les journaux applicatifs au niveau debug.
            log_message('debug', '404 automatisée ignorée par le centre de bugs : {method} {path}', [
                'method' => $method,
                'path' => $path,
            ]);
            return;
        }

        if ($status >= 400) {
            $severity = $status >= 500 ? 'critical' : (in_array($status, [401, 403, 404, 405, 422, 429], true) ? 'info' : 'warning');
            BugReportLogger::capture(
                'http',
                $severity,
                'Réponse HTTP ' . $status,
                [
                    'status' => $status,
                    'route' => $path,
                    'method' => $method,
                ],
                $request
            );
        }
    }
}
