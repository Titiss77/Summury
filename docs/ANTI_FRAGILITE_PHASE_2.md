# Phase 2 — Qualité, tests et intégration continue

**Statut : VALIDATION PARTIELLE — socle CI validé, travaux de couverture restants** · **Priorité : critique** · **Dépendance : phases 0 et 1** · **Branche : `chore/anti-fragility-phase-2`**

## Objectif

Détecter les régressions avant fusion et rendre les contrôles de qualité reproductibles, isolés de la production et suffisamment stricts pour bloquer les changements défectueux.

## Changements appliqués

- [x] Branche dédiée créée depuis la phase 1 et conservée séparée de `main`.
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
- [x] Contrôles locaux exécutés : `composer validate --strict`, exigences plateforme, audit Composer, PHPStan, PHP-CS-Fixer et PHPUnit (61 tests / 254 assertions).
- [x] Tests DOM exécutés après formatage : 11 tests réussis, 0 échec.
- [x] Prettier appliqué aux 38 fichiers CSS/JS concernés ; `prettier --check` confirme que tous les fichiers respectent le format attendu.
- [x] Diff des 38 fichiers CSS/JS vide avec `git diff --ignore-all-space` : les modifications locales observées sont limitées aux espaces/à la présentation, sans différence de contenu détectée.
- [x] `git diff --check` ne signale aucune erreur d'espacement.
- [x] Génération des routes avec `php spark routes` vérifiée ; une seule route GET `/favorites` est déclarée vers `FavoritesController::index`.
- [x] Tests HTTP locaux non authentifiés effectués sur l'application : accueil, formulaire de signalement, routes de redirection et jeton CSRF répondent comme attendu ; `/favorites` et `/m` redirigent vers la connexion sans session.
- [x] Configuration locale `development` vérifiée : cookies `HttpOnly` et `SameSite=Lax` ; l'absence de `Secure` et des en-têtes de production est cohérente avec les filtres conditionnés à l'environnement de production.
- [x] CI GitHub Actions verte sur push et pull request pour le HEAD vérifié `f8a6b54e9239e1c294e17add8a883296f320de05` : runs [52855530390](https://github.com/Titiss77/Summury/actions/runs/52855530390) et [52855537662](https://github.com/Titiss77/Summury/actions/runs/52855537662).
- [x] Pull request [#11](https://github.com/Titiss77/Summury/pull/11) ouverte vers `main`, toujours en brouillon et non fusionnée.

## Travail restant avant validation complète

- [ ] Ajouter et exécuter des tests HTTP couvrant les routes publiques et privées, les redirections de session, les rôles, les erreurs et les codes de réponse.
- [ ] Compléter les tests d'intégration des contrôleurs et modèles avec une base isolée ; en particulier les parcours favoris authentifiés (chargement, ajout, suppression, erreurs et CSRF).
- [ ] Étendre les tests DOM aux favoris, cartes, navigation, recherche, messagerie, formulaires et maintenance.
- [ ] Vérifier les différences SQLite / MariaDB et prévoir des tests SQL compatibles avec le moteur de production sans toucher à la base réelle.
- [ ] Étendre progressivement PHPStan au reste de l'application et augmenter son niveau après correction des erreurs existantes.
- [ ] Étendre progressivement PHP-CS-Fixer au code PHP restant après revue du diff de formatage.
- [ ] Ajouter des contrôles de liens internes, routes et ressources statiques avec des assertions déterministes.
- [ ] Déclencher un échec volontaire dans une branche de test isolée et vérifier que la CI échoue bien ; ne pas introduire cet échec dans `main`.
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
npx prettier --check ".\\public\\assets\\css\\**\\*.css" ".\\public\\assets\\js\\**\\*.js"
php spark routes
```

La configuration PHPUnit utilise SQLite en mémoire lorsque `ENVIRONMENT=testing`. Aucun test ne doit utiliser les identifiants ni la base de production.

Les contrôles HTTP locaux effectués en environnement `development` ne remplacent pas des tests d'intégration authentifiés ni une validation de la configuration de production.

## Critères de sortie

- [x] Installation PHP et JavaScript reproductible à partir de leurs fichiers de verrouillage.
- [x] CI verte sur push et pull request pour le commit vérifié.
- [x] Analyse PHPStan et vérification PHP-CS-Fixer exécutées sans erreur sur le périmètre initial convenu.
- [ ] Tests unitaires, intégration, HTTP et DOM couvrant les fonctionnalités critiques.
- [x] Audit des dépendances Composer et npm exécuté sans vulnérabilité signalée.
- [ ] Échec volontaire d'un test confirmé comme bloquant la CI.
- [x] Erreurs de syntaxe PHP/JS/CSS et d'analyse statique contrôlées dans le workflow.
- [ ] Protection de `main` configurée et vérifiée dans GitHub.
- [x] Aucun secret ni aucune base de production utilisé par les tests de la suite actuelle.

**État : socle de qualité installé ; contrôles locaux et CI push/PR réussis sur le HEAD vérifié. La phase 2 reste partiellement validée et ne doit pas encore être considérée comme terminée.**

Ne pas fusionner ni déployer cette phase avant réalisation des contrôles restants, validation des parcours authentifiés et examen final de la pull request.
