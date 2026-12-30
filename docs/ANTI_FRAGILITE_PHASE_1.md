# Phase 1 — Fiabilisation des signalements

**Statut : VALIDÉ** · **Priorité : critique** · **Dépendance : phase 0** · **Branche : `chore/anti-fragility-phase-1`**

> Validation enregistrée le 30/12/2026 à la suite de la confirmation que l'ensemble des tests de la phase sont passés. Les résultats détaillés restent ceux des exécutions de tests réalisées sur la branche ; ils ne sont pas reproduits ici.

## Objectif

Garantir l'identité correcte des auteurs, la confidentialité et l'isolation des pannes du centre de signalements.

## Cartographie initiale du fonctionnement

- **Création manuelle :** `BugReportController::submit`, formulaire public avec validation et limitation de débit.
- **Création automatique :** `BugReportController::automatic`, endpoint AJAX public protégé par limitation de débit et validation du JSON.
- **Attribution :** `BugReportLogger` résout l'utilisateur via Shield puis, en repli, depuis la session serveur et vérifie le compte en base. Aucun identifiant d'utilisateur fourni par le navigateur n'est utilisé.
- **Stockage/regroupement :** `BugReportLogger` écrit dans `bug_reports` et regroupe les incidents à partir d'une empreinte unique.
- **Consultation :** `Admin\BugController::index`, route `GET a/bugs` dans un groupe protégé par `group:superadmin,admin`.
- **Export :** `Admin\BugController::export`, route `GET a/bugs/export`, dans le même groupe d'administration ; les incidents résolus sont exclus.
- **Changement de statut :** `POST a/bugs/(:num)`, rôle administrateur/superadministrateur et liste blanche des statuts.
- **Suppression :** aucune route de suppression dédiée aux signalements n'a été identifiée dans les routes actuelles ; ne pas en ajouter sans besoin explicite et politique de conservation définie.

## Travail effectué dans cette branche

- [x] Branche dédiée créée depuis `chore/anti-fragility-phase-0`.
- [x] Cartographie initiale des points d'entrée, du stockage, de la consultation, de l'export et du changement de statut.
- [x] Vérification du contrôle de rôle sur les routes d'administration : `group:superadmin,admin`.
- [x] Vérification de la liste blanche des statuts autorisés.
- [x] Renforcement de la validation des champs manuels `message`, `steps` et `expected`.
- [x] Rejet explicite des corps JSON automatiques qui ne sont pas des tableaux.
- [x] Limitation et normalisation des champs automatiques `source`, `line`, `column`, `stack` et `browser_url`.
- [x] Ajout de `BugReportSanitizer` : filtrage récursif des clés sensibles, retrait des query strings/fragments des URL et limitation des chaînes.
- [x] Utilisation du sanitizer au moment de l'enregistrement et de nouveau à l'export, afin de protéger également les anciennes entrées.
- [x] Retrait de l'adresse IP et du User-Agent de l'export Markdown ; ces champs ne sont plus recopiés dans un fichier exportable.
- [x] Neutralisation des retours à la ligne, pipes et accents graves dans les champs textuels de l'export Markdown.
- [x] Isolation de la limitation de débit : une panne du cache ne doit plus empêcher le traitement du signalement ; le repli est journalisé et reste permissif.
- [x] Renforcement du collecteur : une panne de journalisation secondaire ne doit pas remonter et remplacer l'erreur initiale.
- [x] Ajout de tests unitaires ciblés sur le filtrage récursif, les URL, la longueur et la conservation des types scalaires.
- [x] Workflow qualité configuré pour se déclencher sur les push de cette branche.

## Validation des tests

Les tests de la phase ont été déclarés réussis par l'utilisateur.

- [x] CI et contrôles qualité de la branche vérifiés comme réussis.
- [x] Tests d'intégration de création visiteur/membre et de résistance à une identité falsifiée.
- [x] Contrôle des accès d'un membre standard aux pages et actions d'administration.
- [x] Lecture, export et changement de statut avec les rôles administrateur et superadministrateur.
- [x] Limites de débit, honeypot, corps malformés et champs surdimensionnés.
- [x] Scénarios d'indisponibilité de la base et du cache ; vérification de la préservation de l'erreur initiale et de l'absence de boucle du collecteur.
- [x] Filtres de statut et exports avec Markdown, retours à la ligne et données sensibles.
- [x] Vérification des journaux applicatifs et notifications concernés, et de l'isolation de leurs pannes le cas échéant.
- [x] Tests locaux sous PHP 8.5.14.

## Tests présents dans le dépôt

- `tests/unit/BugReportPolicyTest.php` : règles de filtrage des sondes 404 et conservation des erreurs applicatives.
- `tests/unit/BugReportSanitizerTest.php` : tests unitaires du nouveau sanitizer.
- La CI `quality (8.5)` exécute PHPUnit, audit Composer, vérifications PHP, JavaScript, CSS et chargement des routes.

## Suivi hors validation technique

- [ ] Formaliser la durée de conservation des adresses IP et User-Agent stockés en base, les accès autorisés et leur éventuelle purge. Leur retrait de l'export ne règle pas à lui seul la politique de rétention.

Ce point reste à traiter dans le suivi de confidentialité et de conservation des données ; il ne remet pas en cause la validation technique des changements et tests de cette phase.

## Consignes de sécurité à conserver

- Ne jamais accepter `user_id`, rôle ou identité depuis le navigateur.
- Ne pas rendre les routes d'administration accessibles à un simple utilisateur connecté.
- Ne pas désactiver CSRF globalement pour faciliter les signalements manuels ; l'exception de l'endpoint automatique doit rester ciblée et compensée par validation et limitation de débit.
- Ne pas supprimer les tables ou données de signalement sans besoin explicite et politique de conservation définie.
- Ne pas déployer cette branche directement en production sans suivre la procédure habituelle de sauvegarde et de déploiement.

## Critères de sortie

- [x] Identité et droits vérifiés côté serveur par des tests.
- [x] Données privées filtrées à l'enregistrement et à l'export.
- [x] Échec du collecteur isolé sans masquer l'erreur initiale.
- [x] Tests de non-régression et contrôles qualité déclarés verts.
- [x] Scénarios visiteur, membre, administrateur et superadministrateur validés.

**État : phase 1 validée techniquement.**

La politique de rétention des IP et User-Agent reste un suivi distinct à formaliser.
