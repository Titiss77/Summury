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
            'regex_episode' => 'required',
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
        if (!is_string($regexEpisode) || false === @preg_match($regexEpisode, '')) {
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
