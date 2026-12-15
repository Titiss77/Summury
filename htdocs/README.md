# Déploiement CodeIgniter 4 sur ByetHost

Ce dépôt utilise CodeIgniter 4.7.7, PHP 8.2 minimum et Composer. Le workflow GitHub Actions teste le projet avec PHP 8.3 puis peut le déployer par FTP sur ByetHost.

## 1. Prérequis côté hébergement

Dans VistaPanel, vérifier avant le premier envoi :

- PHP 8.3 sélectionné pour le domaine (ou une version compatible avec `composer.json`, PHP 8.2 minimum) ;
- extensions PHP `intl`, `mbstring`, `mysqli` et `curl` activées ;
- une base MySQL créée ;
- un certificat SSL actif avant de mettre une URL `https://` dans `app.baseURL` ;
- le chemin FTP exact du dossier web (souvent `htdocs/`, à confirmer dans le gestionnaire FTP).

Le site doit conserver la structure du projet : `app/`, `system/`, `vendor/`, `public/` et `writable/` au même niveau. Le `.htaccess` racine envoie les requêtes vers `public/`. Ne téléverser pas seulement le contenu de `public/`.

## 2. Configurer l'environnement de production

1. Copier `.env.example` en `.env` sur le serveur, à la racine du projet (au même niveau que `app/` et `public/`).
2. Remplacer toutes les valeurs d'exemple.
3. Dans VistaPanel > MySQL Databases, reprendre le hostname, le nom de base, l'utilisateur et le mot de passe exacts. Sur un hébergement mutualisé, le hostname MySQL n'est pas nécessairement `localhost`.
4. Générer localement une clé avec `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` puis la placer dans `encryption.key`.
5. Vérifier `CI_ENVIRONMENT = production`, `database.default.DBDebug = false` et l'URL publique avec slash final.
6. Ne jamais envoyer `.env` sur GitHub ni le partager dans une archive publique.

## 3. Préparer les répertoires inscriptibles

Créer ces dossiers dans le gestionnaire de fichiers ByetHost si nécessaire :

- `writable/cache/`
- `writable/logs/`
- `writable/session/`
- `writable/uploads/`

Le processus PHP doit pouvoir écrire dans `writable/` et ses sous-dossiers. Commencer avec les permissions proposées par l'hébergeur (généralement 755/775 selon son système) ; ne pas mettre 777 sans nécessité. Le `.htaccess` de `writable/` interdit l'accès HTTP direct.

Le workflow FTP exclut volontairement tout le dossier `writable/` : les caches, logs, sessions et fichiers déposés par les utilisateurs ne seront pas écrasés par un déploiement.

## 4. Configurer le déploiement GitHub Actions

Dans GitHub > dépôt > Settings > Secrets and variables > Actions, créer ces **secrets** :

| Nom | Valeur |
|---|---|
| `FTP_SERVER` | Nom d'hôte FTP donné dans VistaPanel (sans `ftp://`) |
| `FTP_USERNAME` | Identifiant FTP |
| `FTP_PASSWORD` | Mot de passe FTP |
| `FTP_SERVER_DIR` | Dossier distant exact, avec slash final (ex. `htdocs/`, à confirmer) |

Créer aussi la variable `SITE_URL` avec l'URL publique complète, par exemple `https://exemple.byethost.../`.

Le workflow `.github/workflows/ci-deploy.yml` :

- se lance sur les push vers `main`, les pull requests et manuellement ;
- valide Composer, installe les dépendances, vérifie la syntaxe PHP et lance PHPUnit ;
- déploie seulement après réussite des tests, sur `main` ou après déclenchement manuel ;
- n'efface pas le dossier distant (`dangerous-clean-slate: false`) ;
- exclut `.env`, les tests, les fichiers Docker et `writable/`.

Le protocole configuré est FTP sur le port 21, car il est largement pris en charge par les comptes VistaPanel. Si le panneau fournit explicitement FTPS, on pourra remplacer `protocol: ftp` par le mode FTPS pris en charge par le serveur et l'action.

## 5. Première mise en ligne

Pour le tout premier déploiement, il est recommandé de procéder manuellement :

1. Sauvegarder les fichiers déjà présents sur l'hébergement.
2. Envoyer le projet complet à la racine du dossier web, en conservant `app/`, `system/`, `vendor/`, `public/` et `writable/`.
3. Créer le `.env` de production sur le serveur.
4. Créer les sous-dossiers `writable` listés plus haut.
5. Attention : cette archive ne contient pas de dump SQL ni de migration initiale complète. Les deux migrations présentes sont des évolutions de la table `item` et supposent une base déjà créée avec le schéma de l’application. Il faut donc conserver / exporter la base existante ou fournir son export SQL avant de reconstruire une base vide.
6. Tester la page d'accueil, la connexion, les formulaires, les images, les appels API et les emails.
7. Une fois ce test réussi, activer les secrets GitHub et pousser sur `main` pour les déploiements suivants.

Ne pas lancer de migration en production sans sauvegarde de la base. Les migrations existantes peuvent être exécutées avec `php spark migrate` uniquement si un accès CLI/SSH est disponible et après vérification de leur impact. Le FTP seul ne permet pas d'exécuter `spark`.

## 6. Surveillance et dépendances

- `.github/workflows/monitor.yml` vérifie le code HTTP du site toutes les 6 heures et peut être lancé manuellement.
- `.github/dependabot.yml` surveille les mises à jour Composer et GitHub Actions chaque semaine.
- Les exécutions et erreurs des workflows sont consultables dans l'onglet Actions du dépôt.

## 7. Limites à valider sur le compte réel

Le ZIP ne contient ni le `.env` de production, ni les identifiants FTP, ni les identifiants MySQL, ni l'URL exacte du site. Ces éléments doivent être saisis dans VistaPanel et GitHub par le propriétaire du compte. Le déploiement ne peut donc pas être testé contre le serveur réel depuis ce paquet.
