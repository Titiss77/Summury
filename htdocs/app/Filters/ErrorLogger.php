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

        // Les erreurs serveur sont automatiquement centralisées. On ne stocke
        // jamais le corps de la réponse, qui pourrait contenir des données privées.
        if ($status >= 500) {
            BugReportLogger::capture(
                'server',
                'critical',
                'Erreur HTTP ' . $status,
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
