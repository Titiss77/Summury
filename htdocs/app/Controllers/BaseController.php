<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\DatabaseLogCleanup;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Contrôleur principal dont héritent tous les autres contrôleurs.
 * Permet d'initialiser les composants globaux de l'application.
 */
abstract class BaseController extends Controller
{
    protected $request;
    protected $helpers = [];

    /**
     * Initialisation du contrôleur (exécuté à chaque requête).
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        // Entretien automatique de la base, limité à une exécution par jour.
        DatabaseLogCleanup::runOnceDaily();
    }

    /**
     * Limite les signalements pour éviter qu'un navigateur ou un script
     * défectueux ne surcharge le centre de bugs.
     */
    protected function isRateLimited(int $maxAttempts, int $windowSeconds = 3600): bool
    {
        try {
            $requestPath = (string) $this->request->getUri()->getPath();
            $key = 'bug-report-rate-limit-'.hash(
                'sha256',
                (string) $this->request->getIPAddress().'|'.$requestPath
            );

            $cache = service('cache');
            $attempts = $cache->get($key);

            if (null === $attempts || false === $attempts) {
                $cache->save($key, 1, $windowSeconds);

                return false;
            }

            $attempts = (int) $attempts + 1;
            $cache->save($key, $attempts, $windowSeconds);

            return $attempts > $maxAttempts;
        } catch (\\Throwable $exception) {
            // Le collecteur ne doit pas devenir indisponible parce que le cache l'est.
            try {
                log_message('warning', 'BugReport rate limiter indisponible : {message}', [
                    'message' => $exception->getMessage(),
                ]);
            } catch (\\Throwable) {
                error_log('BugReport rate limiter indisponible.');
            }

            return false;
        }
    }
}
