<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Exceptions as ExceptionsConfig;
use Throwable;

/**
 * Centralise les exceptions PHP avant de déléguer l'affichage à CodeIgniter.
 */
class BugReportExceptionHandler implements ExceptionHandlerInterface
{
    public function __construct(private ExceptionsConfig $config)
    {
    }

    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        $path = (string) $request->getUri()->getPath();
        $method = strtoupper((string) $request->getMethod());
        $userAgent = (string) $request->getServer('HTTP_USER_AGENT');

        if (
            $statusCode >= 400
            && !BugReportPolicy::shouldIgnoreHttpError($path, $method, $statusCode, $userAgent)
        ) {
            BugReportLogger::capture(
                'exception',
                $statusCode >= 500 ? 'critical' : 'warning',
                $exception::class . ': ' . $exception->getMessage(),
                [
                    'exception_class' => $exception::class,
                    'file' => clean_path($exception->getFile()),
                    'line' => $exception->getLine(),
                    'status' => $statusCode,
                    'trace' => $exception->getTraceAsString(),
                ],
                $request
            );
        }

        (new ExceptionHandler($this->config))->handle(
            $exception,
            $request,
            $response,
            $statusCode,
            $exitCode
        );
    }
}
