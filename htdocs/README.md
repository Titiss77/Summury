# Summury

Application web de gestion de collections et de progression (films, séries, anime, mangas et autres contenus), basée sur CodeIgniter 4.7.7.

## Prérequis

- PHP 8.5.x (PHP 8.6 et supérieur sont exclus) ;
- Composer 2 ;
- Node.js 22.22.1 et npm pour les contrôles JavaScript/DOM ;
- MySQL/MariaDB en production (SQLite en mémoire est utilisé pour les tests) ;
- extensions PHP utilisées par le projet : `intl`, `mbstring`, `mysqli`, `curl`, `openssl` et `pdo_sqlite` pour les tests.

## Installation locale

1. Cloner le dépôt.
2. Se placer dans `htdocs/`.
3. Installer les dépendances PHP verrouillées : `composer install`.
4. Installer les dépendances JavaScript : `npm install`.
5. Copier `.env_default` vers `.env`, puis renseigner l'URL, la base de données et les clés API nécessaires.
6. Générer une clé de chiffrement dédiée à la messagerie :

   ```bash
   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
   ```

   Copier le résultat dans `MESSAGING_ENCRYPTION_KEY`. Cette clé doit rester identique dans le temps : la remplacer rendrait illisibles les messages déjà chiffrés. Ne jamais la versionner ni la partager.

7. Lancer les migrations nécessaires après sauvegarde de la base :

   ```bash
   php spark migrate
   ```

   Les migrations ajoutent notamment la colonne `item.titre_original` et la table `security_rate_limits`. Elles doivent être appliquées avant d'utiliser la réinitialisation de mot de passe.

8. En production, renseigner `CI_ENVIRONMENT = production`, activer HTTPS au niveau de l'hébergement/proxy et vérifier que les IP du proxy sont correctement configurées avant d'activer les cookies sécurisés et HSTS.

9. Démarrer le serveur de développement :

   ```bash
   php spark serve
   ```

## Mode maintenance

Le mode maintenance bloque l'accès aux visiteurs et aux comptes ordinaires tout en laissant les administrateurs et superadministrateurs travailler sur le site.

Dans le fichier `.env` de l'environnement concerné :

```dotenv
MAINTENANCE_MODE = true
MAINTENANCE_MESSAGE = "Summury est temporairement indisponible. Nous effectuons une maintenance."
MAINTENANCE_RETRY_AFTER = 3600
```

- `MAINTENANCE_MODE = false` désactive le mode (valeur par défaut).
- `MAINTENANCE_MODE = true` active la réponse HTTP 503 pour les visiteurs.
- Les comptes appartenant au groupe `admin` ou `superadmin` conservent l'accès à l'application.
- Les pages de connexion, de déconnexion et de récupération de mot de passe restent accessibles pour permettre à un administrateur de se connecter pendant la maintenance.
- Les ressources statiques restent accessibles. Les appels AJAX/API reçoivent une réponse JSON HTTP 503.
- `MAINTENANCE_RETRY_AFTER` indique le délai annoncé au navigateur en secondes (limité entre 60 et 86400).

Le réglage se fait dans `.env` : aucun déploiement de code n'est nécessaire pour activer ou désactiver la maintenance. Ne pas recopier ces paramètres dans un dépôt public avec des secrets.

## Configuration des API

- `TMDB_API_KEY` : clé API v3 TMDB ;
- `TMDB_API_READ_ACCESS_TOKEN` : alternative, jeton Read Access API v4 ;
- `YOUTUBE_API_KEY` : clé YouTube Data API si la recherche vidéo est utilisée ;
- `MESSAGING_ENCRYPTION_KEY` : clé Base64 de 32 octets pour AES-256-GCM.

Pour TMDB, le jeton Read Access est prioritaire s'il est renseigné ; sinon la clé API v3 est utilisée.

## Déploiement sur ByetHost

1. Sauvegarder les fichiers et la base de données existants.
2. Transférer le projet en conservant la structure `app/`, `system/`, `vendor/`, `public/` et `writable/`.
3. Créer le fichier `.env` sur le serveur à partir de `.env_default`, avec les paramètres de production et les secrets.
4. Vérifier les extensions PHP, les permissions d'écriture sur `writable/` et le certificat SSL.
5. Vérifier l'accès au site, la connexion, les formulaires, les images, les API et la messagerie.

Le dépôt ne contient pas les identifiants de production ni un export SQL complet. Les migrations existantes sont des évolutions et ne remplacent pas une sauvegarde/restauration du schéma et des données de l'application.

## Tests et contrôles

Le workflow GitHub Actions `.github/workflows/quality-audit.yml` contrôle les versions PHP/Node, les dépendances Composer, l'analyse statique PHPStan, le style PHP-CS-Fixer, PHPUnit, les tests JavaScript/DOM, les syntaxes JavaScript/CSS et le chargement des routes.

Depuis `htdocs/` :

```bash
composer validate --strict
composer check-platform-reqs
composer audit
composer analyse
composer style:check
composer test
npm install
npm run test:dom
```

La suite PHPUnit bascule automatiquement sur SQLite en mémoire lorsque l'environnement est `testing`. Ne pas utiliser une base de production pour exécuter les tests.

Ne pas lancer de migration en production sans sauvegarde préalable de la base de données.
