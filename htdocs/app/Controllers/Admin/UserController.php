<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\RoleManagementPolicy;
use App\Models\AuditLogModel;
use App\Models\ItemModel;

class UserController extends BaseController
{
    /**
     * Liste tabulaire de l'ensemble des utilisateurs enregistrés sur la plateforme.
     */
    public function index()
    {
        $users = auth()->getProvider();

        $data = [
            'users' => $users->where('id !=', 0)->findAll(),
            'title' => 'Gestion des utilisateurs',
        ];

        return view('admin/users/index', $data);
    }

    /**
     * Affiche la vue d'édition des rôles et informations d'un utilisateur cible.
     *
     * @param mixed $id
     */
    public function edit($id)
    {
        $users = auth()->getProvider();
        $user = $users->findById($id);
        $currentUser = auth()->user();

        if (!$user) {
            return redirect()->to('a/u')->with('error', 'Utilisateur introuvable.');
        }

        // Protection : seul un SuperAdmin peut modifier les comptes administrateurs
        if (!RoleManagementPolicy::canManageTarget(
            $currentUser->inGroup('superadmin'),
            $user->inGroup('admin', 'superadmin')
        )) {
            $audit = new AuditLogModel();
            $audit->logAction('Alerte Sécurité', "L'admin ID {$currentUser->id} a tenté d'accéder à la page d'édition du SuperAdmin ID {$id}.");

            return redirect()->to('a/u')->with('error', 'Accréditation insuffisante pour modifier cette cible.');
        }

        $availableGroups = RoleManagementPolicy::availableGroups(
            $currentUser->inGroup('superadmin'),
            config('AuthGroups')->groups
        );

        // Récupération des statistiques détaillées de l'utilisateur
        $itemModel = new ItemModel();
        $stats = $itemModel->getUserProfileStats((int) $id);
        $series = $itemModel->getUserProfileSeries((int) $id);

        $data = [
            'user' => $user,
            'title' => "Modifier l'utilisateur",
            'availableGroups' => $availableGroups,
            'stats' => $stats,
            'series' => $series,
        ];

        return view('admin/users/edit', $data);
    }

    /**
     * Processus de mise à jour des paramètres du profil administrateur / rôles.
     *
     * @param mixed $id
     */
    public function update($id)
    {
        $users = auth()->getProvider();
        $user = $users->findById($id);
        $currentUser = auth()->user();
        $audit = new AuditLogModel();

        if (!$user) {
            return redirect()->to('a/u')->with('error', 'Utilisateur introuvable.');
        }

        if (!RoleManagementPolicy::canManageTarget(
            $currentUser->inGroup('superadmin'),
            $user->inGroup('admin', 'superadmin')
        )) {
            return redirect()->to('a/u')->with('error', 'Accréditation insuffisante pour modifier cette cible.');
        }

        $allowedGroups = array_keys(RoleManagementPolicy::availableGroups(
            $currentUser->inGroup('superadmin'),
            config('AuthGroups')->groups
        ));
        $availableGroups = implode(',', $allowedGroups);
        $rules = [
            'username' => "required|alpha_numeric_space|min_length[3]|max_length[30]|is_unique[users.username,id,{$id}]",
            'group' => "permit_empty|in_list[{$availableGroups}]",
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $oldUsername = $user->username;
        $newUsername = $this->request->getPost('username');
        $newGroup = $this->request->getPost('group');

        if (is_string($newGroup) && '' !== $newGroup
            && !RoleManagementPolicy::canAssignGroup($currentUser->inGroup('superadmin'), $newGroup)) {
            $audit->logAction('Alerte Sécurité', "Tentative d'attribution d'un rôle privilégié bloquée pour la cible ID {$id}.");

            return redirect()->to('a/u')->with('error', 'Attribution du rôle refusée.');
        }

        $fillData = [
            'username' => $newUsername,
        ];
        $user->fill($fillData);
        $db = db_connect();
        $db->transBegin();

        try {
            if (!$users->save($user)) {
                throw new \RuntimeException("Échec de l'enregistrement du profil.");
            }
            if (is_string($newGroup) && '' !== $newGroup) {
                $user->syncGroups($newGroup);
            }
            if (false === $db->transStatus()) {
                throw new \RuntimeException('La transaction de mise à jour du profil a échoué.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[Admin/User] Mise à jour utilisateur {id} annulée : {message}', [
                'id' => $id,
                'message' => $e->getMessage(),
            ]);

            return redirect()->back()->withInput()->with('error', "Échec de l'enregistrement en base.");
        }

        $logDetails = "Mise à jour du compte ID {$id}. ";
        if ($oldUsername !== $newUsername) {
            $logDetails .= "Pseudo: '{$oldUsername}' -> '{$newUsername}'. ";
        }

        if (is_string($newGroup) && '' !== $newGroup) {
            $logDetails .= "Nouveau groupe de sécurité assigné : [{$newGroup}].";
        }

        $audit->logAction('Modification Profil', $logDetails);

        return redirect()->to('a/u')->with('message', 'Paramètres utilisateurs synchronisés.');
    }

    /**
     * Bannit temporairement un utilisateur (Gèle la connexion).
     *
     * @param mixed $id
     */
    public function delete($id)
    {
        $users = auth()->getProvider();
        $user = $users->findById($id);
        $currentUser = auth()->user();
        $audit = new AuditLogModel();

        if (!$user) {
            return redirect()->to('a/u')->with('error', 'Utilisateur introuvable.');
        }

        if ($id == $currentUser->id) {
            return redirect()->to('a/u')->with('error', 'Auto-neutralisation impossible.');
        }

        if (!RoleManagementPolicy::canManageTarget(
            $currentUser->inGroup('superadmin'),
            $user->inGroup('admin', 'superadmin')
        )) {
            return redirect()->to('a/u')->with('error', 'Accréditation insuffisante pour interdire ce profil.');
        }

        $user->ban("Accès révoqué par l'administration.");
        $audit->logAction('Sanction : Bannissement', "Le compte ID {$id} ('{$user->username}') a été suspendu de la plateforme.");

        return redirect()->to('a/u')->with('message', 'Le profil a été suspendu avec succès. Ses cartes ont été conservées.');
    }

    /**
     * Lève la restriction d'accès d'un utilisateur précédemment banni.
     *
     * @param mixed $id
     */
    public function unban($id)
    {
        $users = auth()->getProvider();
        $user = $users->findById($id);
        $currentUser = auth()->user();
        $audit = new AuditLogModel();

        if (!$user) {
            return redirect()->to('a/u')->with('error', 'Utilisateur introuvable.');
        }

        if (!RoleManagementPolicy::canManageTarget(
            $currentUser->inGroup('superadmin'),
            $user->inGroup('admin', 'superadmin')
        )) {
            return redirect()->to('a/u')->with('error', 'Accréditation insuffisante pour réhabiliter ce profil.');
        }

        $user->unBan();
        $audit->logAction('Réhabilitation Compte', "Le bannissement du compte ID {$id} ('{$user->username}') a été levé.");

        return redirect()->to('a/u')->with('message', "Le compte a été réhabilité. L'utilisateur peut à nouveau se connecter et accéder à ses cartes.");
    }
}
