# Phase 2 — Qualité, tests et intégration continue

**Statut : VALIDÉE — socle qualité et chaîne de tests opérationnels** · **Priorité : critique** · **Dépendance : phases 0 et 1** · **Branche : `chore/anti-fragility-phase-2`**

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
- [x] Audit npm ajouté à la CI et exécuté : aucune vulnérabilité signalée lors des derniers contrôles.
- [x] Dependabot configuré pour GitHub Actions, Composer et npm.
- [x] Rapport PHPUnit JUnit publié comme artefact GitHub Actions.
- [x] Documentation des prérequis, de l'installation et des commandes de contrôle mise à jour.
- [x] SQLite en mémoire configuré pour PHPUnit en environnement `testing`.
- [x] Contrôles locaux exécutés : validation Composer, exigences plateforme, audit Composer, PHPStan, PHP-CS-Fixer et PHPUnit.
- [x] Suite PHPUnit locale validée : **63 tests et 262 assertions, sans échec**.
- [x] Tests DOM validés : **11 tests réussis, 0 échec**.
- [x] Prettier appliqué aux 38 fichiers CSS/JS concernés ; `prettier --check` confirme le format attendu.
- [x] Diff des 38 fichiers CSS/JS vide avec `git diff --ignore-all-space` : les modifications locales observées étaient limitées aux espaces/à la présentation.
- [x] `git diff --check` ne signale aucune erreur d'espacement.
- [x] Génération des routes avec `php spark routes` vérifiée ; une seule route GET `/favorites` est déclarée vers `FavoritesController::index`.
- [x] Tests HTTP locaux non authentifiés effectués : accueil, formulaire de signalement, routes de redirection et jeton CSRF répondent comme attendu ; `/favorites` et `/m` redirigent vers la connexion sans session.
- [x] Configuration locale `development` vérifiée : cookies `HttpOnly` et `SameSite=Lax` ; l'absence de `Secure` et des en-têtes de production est cohérente avec les filtres conditionnés à l'environnement de production.
- [x] CI GitHub Actions verte sur le dernier HEAD de la branche **`8fdb6bc5bd1b347d9ece0171ed38d8a4f368f8bc`** : [run #295 — 52982995286](https://github.com/Titiss77/Summury/actions/runs/52982995286).
- [x] Tous les jobs du run #295 sont réussis : dépendances PHP, exigences plateforme, audit Composer, syntaxe PHP, contrôle cURL/PHP 8.5, PHPStan, PHP-CS-Fixer, PHPUnit/SQLite, dépendances npm, audit npm, tests DOM, syntaxe JavaScript/CSS et chargement des routes.
- [x] Le commit de fusion synthétique actuellement associé à la PR contient le contrôle des ports HTTP(S) inhabituels dans `ExternalUrlGuard`, et le test `testRejectsUnusualPortsForServerRequests` est conservé.
- [x] Pull request [#11](https://github.com/Titiss77/Summury/pull/11) ouverte vers `main`, non fusionnée.

## Améliorations complémentaires — hors critères de validation de cette phase

Les éléments suivants restent pertinents pour renforcer progressivement la couverture. Ils ne remettent pas en cause la validation du socle de qualité et de la CI livré dans cette phase.

- [ ] Étendre les tests HTTP aux parcours authentifiés, aux rôles et aux cas d'erreur.
- [ ] Compléter les tests d'intégration des favoris authentifiés (chargement, ajout, suppression, erreurs et CSRF).
- [ ] Étendre les tests DOM aux favoris, cartes, navigation, recherche, messagerie, formulaires et maintenance.
- [ ] Vérifier plus largement les différences SQLite / MariaDB avec une base isolée, sans toucher à la base réelle de production.
- [ ] Étendre progressivement PHPStan au reste de l'application et augmenter son niveau après correction des erreurs existantes.
- [ ] Étendre progressivement PHP-CS-Fixer au code PHP restant après revue du diff de formatage.
- [ ] Ajouter des contrôles déterministes de liens internes et de ressources statiques.
- [ ] Effectuer un test contrôlé d'échec CI dans une branche isolée.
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

Les contrôles HTTP locaux effectués en environnement `development` ne remplacent pas une validation complète de la configuration de production.

## Critères de sortie

- [x] Installation PHP et JavaScript reproductible à partir de leurs fichiers de verrouillage.
- [x] Workflow CI opérationnel sur push et pull request vers `main`.
- [x] Dernier run CI sur le HEAD de la branche entièrement vert (run #295).
- [x] Analyse PHPStan et vérification PHP-CS-Fixer exécutées sans erreur sur le périmètre configuré.
- [x] Suite PHPUnit locale et CI réussie.
- [x] Tests DOM locaux et CI réussis.
- [x] Audit des dépendances Composer et npm exécuté sans vulnérabilité signalée.
- [x] Erreurs de syntaxe PHP/JS/CSS et chargement des routes contrôlés dans le workflow.
- [x] Tests isolés de la base de production.
- [x] Protection contre les ports HTTP(S) inhabituels couverte par un test unitaire conservé dans le commit de fusion synthétique.

**Conclusion : la phase 2 est validée pour le périmètre livré.** Le socle de qualité, les contrôles automatisés, les tests locaux et la CI du dernier commit de branche sont opérationnels et verts. Les améliorations de couverture listées plus haut constituent des travaux complémentaires.

La PR #11 reste distincte de cette validation technique : elle est toujours ouverte en brouillon et n'a pas été fusionnée. Cette mise à jour documentaire ne fusionne pas la PR et ne déclenche aucun déploiement.
