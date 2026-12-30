# Phase 2 — Qualité, tests et intégration continue

**Statut : EN COURS** · **Priorité : critique** · **Dépendance : phases 0 et 1** · **Branche : `chore/anti-fragility-phase-2`**

## Objectif

Détecter les régressions avant fusion et rendre les contrôles de qualité reproductibles, isolés de la production et suffisamment stricts pour bloquer les changements défectueux.

## Changements appliqués

- [x] Branche dédiée créée depuis `chore/anti-fragility-phase-1`.
- [x] PHP limité à la ligne 8.5.x dans le workflow ; version CI fixée à PHP 8.5.14.
- [x] Version Composer 2 explicitement demandée dans la CI.
- [x] Version Node.js fixée dans la CI (22.23.3).
- [x] Actions GitHub épinglées à des SHA complets et versions documentées.
- [x] Workflow exécuté sur les pushes de toutes les branches et sur les pull requests vers `main`.
- [x] Concurrence configurée pour annuler les exécutions obsolètes d'une même branche.
- [x] Délais maximaux de job et permissions minimales du workflow définis.
- [x] Commandes Composer ajoutées pour PHPUnit, PHPStan, PHP-CS-Fixer et l'ensemble qualité.
- [x] Configuration PHPStan initiale créée au niveau 0 sur les contrôleurs et bibliothèques applicatifs.
- [x] Configuration PHP-CS-Fixer créée avec un périmètre initial limité au sanitizer et à son test.
- [x] Dépendances JavaScript de test et de formatage déclarées à versions exactes dans `package.json`.
- [x] `htdocs/package-lock.json` généré et versionné ; installation CI effectuée avec `npm ci`.
- [x] Audit npm ajouté à la CI et exécuté localement : aucune vulnérabilité signalée lors du dernier contrôle.
- [x] Dependabot configuré pour GitHub Actions, Composer et npm.
- [x] Rapport PHPUnit JUnit publié comme artefact GitHub Actions.
- [x] Documentation des prérequis, de l'installation et des commandes de contrôle mise à jour.
- [x] SQLite en mémoire configuré pour PHPUnit en environnement `testing`.
- [x] Contrôles locaux rapportés : `composer validate --strict`, exigences plateforme, PHPStan, PHP-CS-Fixer, PHPUnit (61 tests / 254 assertions, y compris ordre aléatoire) et tests DOM (11/11).
- [x] CI GitHub Actions verte sur push pour le commit vérifié `5d1020ea719d5723b8f97fea2558fca127176a4e` (run 52851350347).
- [x] Branche synchronisée avec `main` lors du dernier contrôle GitHub : 21 commits en avance, 0 en retard.

## Travail restant avant validation

- [ ] Ajouter et exécuter des tests HTTP couvrant les routes publiques et privées, les redirections de session, les rôles, les erreurs et les codes de réponse.
- [ ] Compléter les tests d'intégration des contrôleurs et modèles avec une base isolée ; en particulier les parcours favoris authentifiés.
- [ ] Étendre les tests DOM aux favoris, cartes, navigation, recherche, messagerie, formulaires et maintenance.
- [ ] Vérifier les différences SQLite / MariaDB et prévoir des tests SQL compatibles avec le moteur de production sans toucher à la base réelle.
- [ ] Étendre progressivement PHPStan au reste de l'application et augmenter son niveau après correction des erreurs existantes.
- [ ] Étendre progressivement PHP-CS-Fixer au code PHP restant après revue du diff de formatage.
- [ ] Ajouter des contrôles de liens internes, routes et ressources statiques avec des assertions déterministes.
- [ ] Déclencher un échec volontaire dans une branche de test isolée et vérifier que la CI échoue bien ; ne pas introduire cet échec dans `main`.
- [ ] Ouvrir une pull request vers `main` et vérifier qu'un run `pull_request` est vert.
- [ ] Configurer et vérifier la protection de `main` : pull request obligatoire, contrôle CI requis et interdiction des force-push.

## Périmètre des tests et commandes

Depuis `htdocs/` :

```powershell
composer validate --strict
composer install --prefer-dist
composer check-platform-reqs
composer audit
composer analyse
composer style:check
composer test
npm ci --ignore-scripts
npm audit --audit-level=low
npm run test:dom
```

La configuration PHPUnit utilise SQLite en mémoire lorsque `ENVIRONMENT=testing`. Aucun test ne doit utiliser les identifiants ni la base de production.

## Critères de sortie

- [x] Installation PHP et JavaScript reproductible à partir de leurs fichiers de verrouillage.
- [ ] CI complète verte sur push et pull request.
- [x] Analyse PHPStan et vérification PHP-CS-Fixer exécutées sans erreur sur le périmètre initial convenu.
- [ ] Tests unitaires, intégration, HTTP et DOM couvrant les fonctionnalités critiques.
- [x] Audit des dépendances Composer et npm exécuté.
- [ ] Échec volontaire d'un test confirmé comme bloquant la CI.
- [x] Erreurs de syntaxe PHP/JS/CSS et d'analyse statique contrôlées dans le workflow.
- [ ] Protection de `main` configurée et vérifiée dans GitHub.
- [x] Aucun secret ni aucune base de production utilisé par les tests de la suite actuelle.

**État : socle de qualité initial installé et CI push verte ; phase non validée.**

Ne pas fusionner ni déployer cette phase avant validation des éléments restants et examen de la CI sur une pull request.
