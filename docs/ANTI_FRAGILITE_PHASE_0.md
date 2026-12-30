# Phase 0 — Inventaire, environnement et versions

**Statut : VALIDÉE** · **Priorité : critique** · **Branche : `chore/anti-fragility-phase-0`**  
**Clôture : 30/12/2026**

## Objectif

Établir une base technique vérifiable et reproductible. PHP 8.5 est la version maximale autorisée : PHP 8.6 et ultérieur doivent être refusés par Composer et exclus de la CI.

## Travail effectué

- [x] Branche de travail dédiée créée depuis `main` ; aucune modification directe de `main`.
- [x] Inventaire initial de l'architecture, des routes, migrations, tests et workflow CI.
- [x] Risques initiaux et informations de production recensés.
- [x] `composer.json` : PHP limité à `~8.5.0` (>= 8.5.0 et < 8.6.0).
- [x] Contraintes des dépendances de framework et outils de développement actualisées.
- [x] Plateforme Composer fixée à PHP 8.5.0 et contrôle de plateforme activé.
- [x] `composer.lock` généré et versionné ; les dépendances de production verrouillées sont cohérentes entre les versions comparées.
- [x] Workflow qualité configuré sur PHP 8.5 et exécuté avec succès sur la branche.
- [x] `vendor/` retiré du suivi Git et ignoré ; les dépendances sont reconstruites depuis `composer.lock`.
- [x] Protection HTTP des répertoires internes vérifiée en local : accès direct à `vendor/autoload.php` et `vendor/composer/installed.json` refusé en HTTP (403 attendu).
- [x] Installation de production reconstruite localement avec `composer install --no-dev --prefer-dist --optimize-autoloader`.
- [x] Tests Composer locaux réussis après reconstruction : `composer check-platform-reqs --no-dev` et `composer validate --strict`.
- [x] Tests fonctionnels locaux réussis après reconstruction du nouveau `vendor/`.
- [x] Nouveau `vendor/` transféré sur ByetHost ; tests fonctionnels de production réussis. L'ancien `vendor/` avait été sauvegardé avant remplacement.
- [x] Pages de production vérifiées après transfert, notamment l'accueil, les catégories (`/c/2` et autres catégories) et les favoris, ainsi que la navigation et l'authentification.
- [x] Protocole découpé en un fichier de suivi par phase.

## Environnements confirmés

| Élément | Local | Production |
|---|---|---|
| PHP | 8.5.14 | PHP 8.5 sélectionné sur ByetHost |
| MariaDB | 10.11.20 | 11.8.10-MariaDB |
| Extensions PHP contrôlées | `ctype`, `intl`, `json`, `mbstring` : OK | Extensions requises annoncées disponibles |

La version locale de MariaDB est antérieure à celle de production. Les tests fonctionnels effectués ne remplacent pas un test de migration/restauration sur une copie de la base de production.

## Résultats des contrôles

- `composer validate --strict` : réussi (`composer.json` valide).
- `composer check-platform-reqs --no-dev` : réussi avec PHP 8.5.14 ; `ext-ctype`, `ext-intl`, `ext-json`, `ext-mbstring` et PHP conformes.
- Installation de production : `composer install --no-dev --prefer-dist --optimize-autoloader` exécutée avec succès.
- CI GitHub : succès, workflow `quality (8.5)`, run [52787523025](https://github.com/Titiss77/Summury/actions/runs/52787523025), commit `cfa12e912d15323da8d196021f1115cc1406d575`.
- Vérification HTTP locale : les fichiers internes de `vendor/` restent protégés par le `.htaccess` racine.
- Production : le remplacement du seul dossier `vendor/` par la version reconstruite a corrigé le dysfonctionnement ; les parcours vérifiés fonctionnent désormais.

## Réserve opérationnelle

Les possibilités d'export et de restauration du code et de la base sur ByetHost ont été confirmées. En revanche, aucun compte-rendu de test complet de restauration isolée (base et fichiers dans un environnement séparé), ni de vérification spécifique des tâches cron, n'est consigné dans cette phase. Ces contrôles doivent être réalisés avant une opération de restauration réelle ou si l'application dépend de tâches planifiées ; ils ne remettent pas en cause les tests fonctionnels et techniques déjà validés.

## Consignes pour la suite

- Pour reconstruire les dépendances de production depuis le dépôt, utiliser `composer install --no-dev --prefer-dist --optimize-autoloader`.
- Ne pas utiliser `composer update` lors d'une installation ou d'un déploiement : cette commande recalcule les versions et peut modifier `composer.lock`.
- Ne jamais versionner `vendor/`.
- Conserver une sauvegarde de l'ancien `vendor/` jusqu'à validation du déploiement.
- Ne pas déployer directement depuis une installation contenant les dépendances de développement.
- Toute mise à jour future de dépendances doit être isolée dans une branche dédiée, suivie d'une CI complète et de tests fonctionnels.

## Critères de sortie

- [x] PHP 8.5.x est la cible ; PHP 8.6 et ultérieur sont exclus par la contrainte Composer.
- [x] `composer.json` et `composer.lock` sont cohérents.
- [x] Contrôles Composer locaux réussis.
- [x] CI complète de la branche réussie.
- [x] Environnement PHP et version SQL de production identifiés.
- [x] Dépendances de production reconstruites et déployées proprement.
- [x] Fonctionnement des parcours applicatifs vérifié en local et en production après remplacement de `vendor/`.
- [x] Aucune migration ni modification de données de production effectuée dans cette phase.

**État final : PHASE 0 VALIDÉE ET PRÊTE À ÊTRE MERGÉE.**  
La réserve relative au test de restauration isolée et aux tâches cron est conservée comme suivi opérationnel, sans bloquer la clôture technique de cette phase.
