# Phase 4 — Sécurité et contrôle des accès

**Statut : À FAIRE** · **Priorité : critique** · **Dépendance : phases 0 à 3**

## Objectif
Empêcher les accès non autorisés et limiter les conséquences d'une entrée malveillante.

## Travail à faire
- [ ] Inventorier les routes : méthode HTTP, authentification, rôle, propriétaire, validation et CSRF.
- [ ] Vérifier les autorisations dans contrôleurs et modèles, pas uniquement dans l'interface.
- [ ] Construire une matrice visiteur/membre/modérateur/admin/superadmin.
- [ ] Tester les accès horizontaux et verticaux.
- [ ] Valider les entrées serveur avec listes autorisées et limites de taille.
- [ ] Échapper les sorties HTML et contrôler Markdown, URLs et contenus externes.
- [ ] Auditer uploads : type réel, taille, extension, nom, stockage et accès.
- [ ] Vérifier cookies de session, HTTPS, proxy de confiance et en-têtes.
- [ ] Vérifier que secrets et fichiers locaux ne sont pas versionnés.
- [ ] Auditer dépendances Composer et npm.
- [ ] Ajuster les limites de débit des actions sensibles.
- [ ] Journaliser les refus sans secrets ni données superflues.
- [ ] Contrôler exports et téléchargements privés.
- [ ] Tester récupération de mot de passe, suppression de compte et invalidation des sessions.

## Tests attendus
- Utilisateur A tente de lire/modifier une ressource de B.
- Visiteur tente une route privée.
- Membre tente une route admin.
- POST sans jeton CSRF valide.
- Paramètres inattendus, identifiants invalides et valeurs trop longues.
- HTML/script injecté et URL externe non autorisée.
- Accès direct à un fichier ou export privé.

## Critères de sortie
- Matrice de permissions testée sur les routes sensibles.
- Aucun secret versionné.
- Vulnérabilités critiques corrigées ou explicitement bloquées.
