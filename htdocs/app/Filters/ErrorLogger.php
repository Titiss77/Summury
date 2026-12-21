<?php

declare(strict_types=1);

namespace App\Filters;

use App\Libraries\BugReportLogger;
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

        // Les réponses 4xx sont conservées comme signaux faibles ; les statuts
        // attendus (authentification, validation, absence de page) sont moins graves.
        // Le corps de réponse n'est jamais stocké.
        if ($status >= 400) {
            $severity = $status >= 500 ? 'critical' : (in_array($status, [401, 403, 404, 405, 422, 429], true) ? 'info' : 'warning');
            BugReportLogger::capture(
                'http',
                $severity,
                'Réponse HTTP ' . $status,
                [
                    'status' => $status,
                    'route' => (string) $request->getUri()->getPath(),
                    'method' => strtoupper((string) $request->getMethod()),
                ],
                $request
            );
        }
    }
}
