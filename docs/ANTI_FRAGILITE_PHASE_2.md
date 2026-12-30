# Phase 2 — Qualité, tests et intégration continue

**Statut : EN COURS** · **Priorité : critique** · **Dépendance : phases 0 et 1** · **Branche : `chore/anti-fragility-phase-2`**

## Objectif

Détecter les régressions avant fusion et rendre les contrôles de qualité reproductibles, isolés de la production et suffisamment stricts pour bloquer les changements défectueux.

## Changements appliqués

- [x] Branche dédiée créée depuis `chore/anti-fragility-phase-1`.
- [x] PHP limité à la ligne 8.5.x dans le workflow ; version CI fixée à PHP 8.5.14.
- [x] Version Composer 2 explicitement demandée dans la CI.
- [x] Version Node.js fixée dans la CI (22.23.3).
- [x] Actions GitHub mises à jour vers des versions de publication précises : checkout 7.0.1, setup-php 2.41.0, setup-node 7.2.0 et upload-artifact 7.0.2.
- [x] Workflow exécuté sur les pushes de toutes les branches et sur les pull requests vers `main`.
- [x] Concurrence configurée pour annuler les exécutions obsolètes d'une même branche.
- [x] Délais maximaux de job et permissions minimales du workflow définis.
- [x] Commandes Composer ajoutées pour PHPUnit, PHPStan, PHP-CS-Fixer et l'ensemble qualité.
- [x] Configuration PHPStan initiale créée au niveau 0 sur les contrôleurs et bibliothèques applicatifs.
- [x] Configuration PHP-CS-Fixer créée avec un périmètre initial limité au sanitizer et à son test, pour éviter de reformater tout le projet sans revue.
- [x] Dépendances JavaScript de test et de formatage déclarées à versions exactes dans `package.json`.
- [x] Dependabot configuré pour GitHub Actions, Composer et npm.
- [x] Rapport PHPUnit JUnit publié comme artefact GitHub Actions.
- [x] Documentation des prérequis, de l'installation et des commandes de contrôle mise à jour.
- [x] SQLite en mémoire conservé comme base PHPUnit via `Config\\Database` en environnement `testing`.

## Travail restant avant validation

- [ ] Générer et versionner `htdocs/package-lock.json` à partir de `package.json`, puis remplacer l'installation npm non verrouillée par `npm ci`. Depuis `htdocs/` : `npm install --package-lock-only --ignore-scripts --no-audit`, puis `npm ci --ignore-scripts` et `npm run test:dom`.
- [ ] Activer l'audit des dépendances npm à partir du lockfile.
- [ ] Exécuter localement `composer validate --strict`, `composer analyse`, `composer style:check`, `composer test` et les tests DOM.
- [ ] Exécuter la CI complète sur cette branche et corriger toutes les régressions.
- [ ] Ajouter des tests unitaires métier pour les validateurs, services et règles de progression critiques.
- [ ] Compléter les tests d'intégration des contrôleurs et modèles avec une base isolée.
- [ ] Ajouter des tests HTTP couvrant routes publiques, privées, rôles, erreurs et codes de réponse.
- [ ] Étendre les tests DOM aux favoris, cartes, navigation, recherche, messagerie, formulaires et maintenance.
- [ ] Vérifier les différences SQLite / MariaDB et prévoir des tests SQL compatibles avec le moteur de production sans toucher à la base réelle.
- [ ] Étendre progressivement PHPStan au reste de l'application et augmenter son niveau après correction des erreurs existantes.
- [ ] Étendre progressivement PHP-CS-Fixer au code PHP restant après revue du diff de formatage.
- [ ] Ajouter des contrôles de liens internes, routes et ressources statiques avec des assertions déterministes.
- [ ] Configurer dans GitHub la protection de `main` : pull request obligatoire, contrôle CI requis et interdiction des force-push. Cette configuration de dépôt n'est pas modifiable par un simple commit de code.
- [ ] Vérifier qu'une PR ne peut pas être fusionnée lorsque le contrôle qualité requis échoue.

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
npm install
npm run test:dom
```

La configuration PHPUnit utilise SQLite en mémoire lorsque `ENVIRONMENT=testing`. Aucun test ne doit utiliser les identifiants ni la base de production.

## Critères de sortie

- [ ] Installation PHP et JavaScript reproductible à partir de leurs fichiers de verrouillage.
- [ ] CI complète verte sur push et pull request.
- [ ] Analyse PHPStan et vérification PHP-CS-Fixer exécutées sans erreur sur le périmètre convenu.
- [ ] Tests unitaires, intégration, HTTP et DOM couvrant les fonctionnalités critiques.
- [ ] Audit des dépendances Composer et npm exécuté.
- [ ] Échec volontaire d'un test confirmé comme bloquant la CI.
- [ ] Erreurs de syntaxe PHP/JS/CSS et d'analyse statique confirmées comme bloquantes.
- [ ] Protection de `main` configurée et vérifiée dans GitHub.
- [ ] Aucun secret ni aucune base de production utilisé par les tests.

**État : socle de qualité initial installé ; phase non validée.**

Ne pas fusionner ni déployer cette phase avant validation des éléments restants et examen de la CI complète.
