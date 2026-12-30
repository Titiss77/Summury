# Phase 1 — Fiabilisation des signalements

**Statut : À FAIRE** · **Priorité : critique** · **Dépendance : phase 0 validée**

## Objectif
Garantir l'identité correcte des auteurs, la confidentialité et l'isolation des pannes du centre de signalements.

## Travail à faire
- [ ] Cartographier création, attribution, consultation, réponse, résolution et export.
- [ ] Vérifier l'identité de l'auteur depuis la session côté serveur ; ne jamais faire confiance à un identifiant navigateur.
- [ ] Vérifier les parcours visiteur, membre, administrateur et superadministrateur.
- [ ] Contrôler les droits de lecture, modification, suppression, export et changement de statut.
- [ ] Vérifier la confidentialité des données personnelles et techniques.
- [ ] Empêcher doublons et abus : limites de débit, validation, honeypot si pertinent.
- [ ] Tester l'indisponibilité de la base, du modèle, des logs et notifications.
- [ ] Garantir qu'un échec du signalement ne masque pas l'erreur initiale.
- [ ] Tester les exports et filtres de statut.
- [ ] Ajouter des tests de non-régression pour les bugs récents du centre.

## Tests attendus
- Création par visiteur et utilisateur authentifié.
- Auteur falsifié dans la requête.
- Lecture/modification par un autre utilisateur.
- Accès membre à une fonction d'administration.
- Signalement répété, contenu invalide et dépassement de débit.
- Indisponibilité du stockage et erreur pendant l'export.

## Critères de sortie
- Identité et droits vérifiés côté serveur.
- Données privées non exposées.
- Échec du collecteur isolé et journalisé sans boucle d'erreur.
- Tests de non-régression et CI verts.
