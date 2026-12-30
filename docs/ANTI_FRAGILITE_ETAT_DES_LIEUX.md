# Summury — état des lieux anti-fragilité

- Date de référence : 30/12/2026
- Branche de travail : chore/anti-fragility-phase-0
- Branche de référence : main
- Commit de référence : cf13b402dc0be38338c13bf305f80ca585a19753
- Arbre Git : 6fcc44e3fd7763ad30dfad8d91b328dd7abbd0da
- Périmètre : inventaire GitHub. Aucun déploiement ni changement de base de production.

## 1. Règle de versions cible

La version PHP maximale retenue est PHP 8.5. PHP 8.6 ne doit pas être introduit dans les environnements, les contraintes Composer ou la CI sans décision explicite.

- Cible d'exécution : PHP 8.5.x uniquement.
- CI : PHP 8.5 uniquement.
- Composer doit exclure PHP 8.6. La contrainte actuelle ^8.2 ne le fait pas.
- Les dépendances non-PHP (Node, outils CSS/JS et actions GitHub) devront être mises à jour vers des versions stables compatibles et verrouillées.
- Les mises à jour majeures doivent être accompagnées de tests, d'un audit et d'une revue des changements.

## 2. Versions observées

| Composant | État observé sur main | Action |
|---|---|---|
| PHP déclaré | ^8.2 dans composer.json | À restreindre à PHP 8.5.x |
| Plateforme Composer | 8.5.0 | À aligner sur la cible PHP 8.5 |
| CI PHP | 8.5 | Conforme |
| CodeIgniter | 4.7.7 dans composer.lock | Version observée récente ; vérifier la dernière stable avant mise à jour |
| Shield | 1.5.0 dans composer.lock | Version observée récente ; vérifier la dernière stable avant mise à jour |
| PHPUnit | ^10.5.16 ou ^11.2 | Bloque PHPUnit 13 ; migration à préparer |
| PHP-CS-Fixer | ^3.95 | Vérifier le verrouillage réel et l'usage dans la CI |
| PHPStan | ^2.3 | Vérifier le verrouillage réel et l'ajouter à la CI |
| Node.js | 22 dans la CI | À réévaluer et verrouiller sur une LTS compatible |
| jsdom | 26.1.0 installé à la volée | À déclarer dans un manifeste npm reproductible |
| Prettier | 3 installé via npx | À verrouiller dans les dépendances de développement |
| MariaDB/MySQL | MySQLi côté application ; version distante non vérifiée | À confirmer sur l'hébergement |
| Base de test | SQLite :memory:, préfixe tests_ | Isolation déclarée ; vérifier l'ensemble des tests |

Les sources amont consultées indiquent CodeIgniter 4.7.7 (06/12/2026), Shield 1.5.0 (25/11/2026) et PHPUnit 13.5.7 (29/12/2026). PHPUnit 13 requiert PHP >= 8.4.1 : il est donc compatible avec PHP 8.5, sous réserve de compatibilité de la suite et des extensions.

## 3. Environnements

### Développement
- Application CodeIgniter 4 située dans htdocs/.
- Dépendances installées via Composer.
- Commande de tests déclarée : composer test.
- Base de tests déclarée : SQLite en mémoire.
- Le poste local précédemment utilisé fonctionne sous PHP 8.5.14 et MariaDB 10.11.20 ; ces versions locales ne prouvent pas les versions de production.

### Production
- Hébergement précédemment identifié : ByetHost.
- Base applicative configurée avec MySQLi.
- La version PHP réellement exécutée, la version MariaDB distante, le commit déployé, les tâches cron et les possibilités de sauvegarde/restauration doivent être confirmés directement sur l'hébergement.
- Aucun secret ni contenu de .env réel n'est inclus dans cet inventaire.

## 4. Architecture et flux repérés

- Framework : CodeIgniter 4 avec Shield pour l'authentification.
- Routes centralisées dans htdocs/app/Config/Routes.php.
- Filtres globaux : maintenance, honeypot, CSRF, journalisation d'erreurs ; en production, anti-inspection, masquage d'en-têtes, obfuscation d'e-mails et minification HTML.
- Contrôleurs repérés : accueil, cartes/items, favoris, communauté, messagerie, profil, signalements et administration.
- Migrations repérées : liens vérifiés, transfert de cartes, communauté, messagerie privée, copies de cartes partagées, signalements, titre original, limites de débit et favoris.
- Dépendances externes repérées : TMDB, YouTube, SMTP, hébergement et CDN/Cloudflare. Les points d'appel exacts seront inventoriés en phases 5 et 6.

## 5. Risques initiaux

| ID | Priorité | Constat vérifié | Phase |
|---|---|---|---|
| INV-01 | Haute | composer.json autorise PHP ^8.2 et n'exclut donc pas PHP 8.6 malgré la cible 8.5. | 0 |
| INV-02 | Haute | PHPUnit est limité aux versions 10/11 alors que PHPUnit 13.5.7 est publié et compatible avec PHP 8.5. | 0/2 |
| INV-03 | Haute | La CI installe jsdom sans manifeste npm versionné et utilise Prettier via npx sans version de patch fixée. | 0/2 |
| INV-04 | Haute | PHPStan et PHP-CS-Fixer figurent dans les dépendances Composer, mais ne sont pas exécutés dans le workflow qualité observé. | 2 |
| INV-05 | Haute | Deux déclarations GET de la route favorites pointent vers FavoriteController::index et FavoritesController::index. Ne pas supprimer l'une avant d'avoir établi le contrôleur réellement utilisé et ajouté les tests de routage. | 0/2/3 |
| INV-06 | Moyenne | htdocs/.env_default contient deux blocs MAINTENANCE avec des valeurs contradictoires. | 0 |
| INV-07 | Moyenne | Les filtres globaux de production et de développement diffèrent ; leurs effets doivent être testés. | 2/4 |
| INV-08 | Haute | La CI utilise une liste statique de branches historiques ; plusieurs noms ne correspondent plus aux branches distantes observées. | 2 |
| INV-09 | Critique | main n'est pas protégée et aucun contrôle de fusion obligatoire n'est configuré. | 2/8 |
| INV-10 | Haute | Le commit déployé, les versions PHP/MariaDB distantes et la procédure effective de rollback ne sont pas prouvés par le dépôt. | 0/7/8 |
| INV-11 | Moyenne | htdocs/tests/README.md est encore le guide générique CodeIgniter et ne décrit pas les tests du projet. | 2 |
| INV-12 | Moyenne | htdocs/.php-cs-fixer.cache est suivi par Git ; un cache d'outil ne devrait pas être versionné. | 2 |

## 6. CI et tests observés

Le workflow .github/workflows/quality-audit.yml :
- utilise Ubuntu, PHP 8.5 et Node 22 ;
- valide Composer, installe les dépendances, vérifie les exigences de plateforme et lance composer audit ;
- vérifie l'alignement de CodeIgniter avec composer.lock ;
- lance le lint PHP, PHPUnit, un test DOM JavaScript, Node --check, Prettier CSS, un contrôle d'équilibre CSS et php spark routes ;
- se déclenche sur push vers une liste explicite de branches, sur PR vers main et manuellement.

Des tests unitaires couvrent notamment les politiques métier, la sécurité, la validation, les favoris, la maintenance et la compatibilité PHP 8.5. Des tests de base de données existent. La couverture réelle et le dernier état CI doivent être mesurés ; aucune réussite n'est présumée à partir de la seule présence des fichiers.

## 7. Schéma fonctionnel simplifié

Navigateur
  → Routes CodeIgniter
  → Filtres globaux (maintenance, CSRF, honeypot, logs)
  → Authentification et autorisations Shield
  → Contrôleurs (cartes, catégories, favoris, communauté, messagerie, profils, signalements, administration)
  → Modèles et migrations
  → MariaDB/MySQL en production ou SQLite en mémoire pour les tests
  → Services externes (TMDB, YouTube, SMTP)

## 8. État d'avancement

| Phase | Statut | Condition de validation |
|---|---|---|
| 0 — Inventaire, référence et versions | En cours | Inventaire complété, versions stabilisées sur PHP 8.5, environnements/déploiement confirmés, tests de référence exécutés |
| 1 — Signalements | À faire | Scénarios d'identité, confidentialité, anti-abus et panne du collecteur testés |
| 2 — Qualité et tests | À faire | CI reproductible, analyses statiques actives, tests critiques et contrôles bloquants configurés |
| 3 — Intégrité et transactions | À faire | Invariants, transactions, contraintes et migrations testés sur copie représentative |
| 4 — Sécurité et accès | À faire | Matrice des permissions et tests d'accès croisés complets |
| 5 — Résilience | À faire | Délais bornés, replis, reprise et exercices de panne validés |
| 6 — Observabilité | À faire | Logs sûrs, corrélation, métriques, alertes et health check vérifiés |
| 7 — Sauvegardes | À faire | Sauvegarde et restauration réelles testées, RPO/RTO mesurés |
| 8 — Déploiement/rollback | À faire | Déploiement traçable et retour arrière testé |
| 9 — Amélioration continue | À faire | Registre post-incident et actions préventives vérifiables en place |

## 9. Éléments non confirmés

Ces éléments nécessitent un accès réel à l'hébergement ou l'exécution des commandes dans le dépôt ; ils ne seront pas inventés :
- commit exact actuellement en production ;
- versions exactes de PHP, Composer, Node et MariaDB en production ;
- tâches cron et fréquence réelle ;
- procédure de sauvegarde existante, emplacement, chiffrement et rétention ;
- test de restauration et temps réel de reprise ;
- état réel des logs/alertes et réception des alertes ;
- résultats actuels de la suite complète de tests et de l'audit des dépendances.

## 10. Règle de progression

Une phase ne sera marquée terminée qu'après exécution des contrôles correspondants, vérification du diff, documentation des résultats et preuve CI. Les migrations destructives, opérations sur les données de production et déploiements restent interdits sans sauvegarde vérifiée et validation explicite.
