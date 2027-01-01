<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AuditLogModel;
use App\Models\SiteConfigModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class SiteConfigController extends BaseController
{
    private $model;

    public function __construct()
    {
        $this->model = new SiteConfigModel();
    }

    public function index()
    {
        $this->checkSuperAdmin();
        $data = [
            'configs' => $this->model->findAll(),
        ];

        return view('admin/site_config/index', $data);
    }

    public function form($id = null)
    {
        $this->checkSuperAdmin();

        $config = null;
        if (null !== $id) {
            $config = $this->model->find($id);
            if (!$config) {
                return redirect()->to('a/sc')->with('error', 'Configuration introuvable.');
            }
        }

        return view('admin/site_config/form', ['config' => $config]);
    }

    public function save()
    {
        $this->checkSuperAdmin();

        $rules = [
            'domain' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $indPage = $this->request->getPost('indicateurs_page_invalide') ?: '[]';
        $indLec = $this->request->getPost('indicateurs_lecteur') ?: '[]';
        $decodedPage = is_string($indPage) ? json_decode($indPage, true) : null;
        $decodedLect = is_string($indLec) ? json_decode($indLec, true) : null;

        $validIndicators = static function ($indicators): bool {
            if (!is_array($indicators)) {
                return false;
            }

            foreach ($indicators as $indicator) {
                if (!is_string($indicator) || '' === trim($indicator)) {
                    return false;
                }
            }

            return true;
        };

        if (!$validIndicators($decodedPage) || !$validIndicators($decodedLect)) {
            return redirect()->back()->withInput()->with('error', 'Les indicateurs doivent être des tableaux JSON contenant uniquement des chaînes non vides.');
        }

        $regexEpisode = $this->request->getPost('regex_episode');
        $regexEpisode = is_string($regexEpisode) ? trim($regexEpisode) : '';
        if ('' !== $regexEpisode && false === @preg_match($regexEpisode, '')) {
            return redirect()->back()->withInput()->with('error', 'L’expression régulière des épisodes est invalide.');
        }

        $id = $this->request->getPost('id');
        $data = [
            'domain' => $this->request->getPost('domain'),
            'regex_episode' => $regexEpisode,
            'indicateurs_page_invalide' => $indPage,
            'indicateurs_lecteur' => $indLec,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($id) {
            if (!$this->model->find($id)) {
                return redirect()->back()->withInput()->with('error', 'Configuration introuvable.');
            }
            if (!$this->model->update($id, $data)) {
                log_message('error', '[SiteConfig] Échec mise à jour configuration {id}: {errors}', [
                    'id' => $id,
                    'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                ]);

                return redirect()->back()->withInput()->with('error', 'Impossible d’enregistrer cette configuration.');
            }
            (new AuditLogModel())->logAction('Mise à jour Config', "Le SuperAdmin a modifié la configuration du domaine '{$data['domain']}'.");
            $message = 'Configuration mise à jour avec succès.';
        } else {
            if (!$this->model->insert($data)) {
                log_message('error', '[SiteConfig] Échec création configuration: {errors}', [
                    'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                ]);

                return redirect()->back()->withInput()->with('error', 'Impossible de créer cette configuration.');
            }
            (new AuditLogModel())->logAction('Création Config', "Le SuperAdmin a ajouté la configuration pour le domaine '{$data['domain']}'.");
            $message = 'Nouvelle configuration ajoutée avec succès.';
        }

        // Vide le cache pour appliquer la nouvelle config immédiatement sur checkDispo()
        cache()->delete('parsing_sites_config');

        return redirect()->to('a/sc')->with('message', $message);
    }


    /**
     * Scanne tous les liens des cartes et ajoute les domaines absents.
     * Les configurations existantes ne sont jamais modifiées.
     */
    public function scanDomains()
    {
        $this->checkSuperAdmin();

        $links = db_connect()->table('item')
            ->distinct()
            ->select('lien')
            ->where('lien IS NOT NULL', null, false)
            ->where('lien !=', '')
            ->get()
            ->getResultArray();

        $existing = [];
        foreach ($this->model->findAll() as $config) {
            $existing[strtolower(trim((string) $config['domain']))] = true;
        }

        $domains = [];
        foreach ($links as $row) {
            $url = trim((string) ($row['lien'] ?? ''));
            if ('' === $url) {
                continue;
            }

            if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
                $url = 'https://' . ltrim($url, '/');
            }

            $parts = parse_url($url);
            $host = is_array($parts) ? strtolower(rtrim((string) ($parts['host'] ?? ''), '.')) : '';
            if ('' === $host || !preg_match('/^[a-z0-9.-]+$/i', $host)) {
                continue;
            }

            $domains[$host] = true;
        }

        $toInsert = [];
        foreach (array_keys($domains) as $domain) {
            if (!isset($existing[$domain])) {
                $toInsert[] = [
                    'domain' => $domain,
                    'regex_episode' => '',
                    'indicateurs_page_invalide' => '[]',
                    'indicateurs_lecteur' => '[]',
                    'is_active' => 0,
                ];
            }
        }

        $db = db_connect();
        $inserted = 0;
        if ([] !== $toInsert) {
            $db->transStart();
            foreach ($toInsert as $config) {
                $exists = $db->table('sites_config')
                    ->where('domain', $config['domain'])
                    ->countAllResults();
                if (0 === $exists && $db->table('sites_config')->insert($config)) {
                    ++$inserted;
                }
            }
            $db->transComplete();

            if (!$db->transStatus()) {
                log_message('error', '[SiteConfig] Échec du scan des domaines.');
                return redirect()->to('a/sc')->with('error', 'Le scan des domaines a échoué.');
            }
        }

        $this->model->clearCache();
        (new AuditLogModel())->logAction(
            'Scan des domaines',
            "Le SuperAdmin a scanné les liens et ajouté {$inserted} domaine(s) à la configuration (" . count($domains) . ' domaine(s) détecté(s)).'
        );

        return redirect()->to('a/sc')->with(
            'message',
            0 === $inserted
                ? 'Scan terminé : aucun nouveau domaine à ajouter.'
                : $inserted . ' nouveau(x) domaine(s) ajouté(s), inactif(s) par défaut.'
        );
    }

    public function delete($id)
    {
        $this->checkSuperAdmin();
        $config = $this->model->find($id);

        if ($config) {
            if (!$this->model->delete($id)) {
                log_message('error', '[SiteConfig] Échec suppression configuration {id}: {errors}', [
                    'id' => $id,
                    'errors' => json_encode($this->model->errors(), JSON_UNESCAPED_UNICODE),
                ]);

                return redirect()->back()->with('error', 'Impossible de supprimer cette configuration.');
            }
            cache()->delete('parsing_sites_config');
            (new AuditLogModel())->logAction('Suppression Config', "Le SuperAdmin a supprimé la configuration du domaine '{$config['domain']}'.");

            return redirect()->back()->with('message', 'Configuration supprimée.');
        }

        return redirect()->back()->with('error', 'Configuration introuvable.');
    }

    /**
     * Sécurité supplémentaire pour s'assurer que seul le superadmin y accède.
     */
    private function checkSuperAdmin(): void
    {
        if (!auth()->loggedIn() || !auth()->user()->inGroup('superadmin')) {
            throw PageNotFoundException::forPageNotFound();
        }
    }
}
