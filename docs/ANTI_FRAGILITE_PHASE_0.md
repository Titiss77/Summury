# Phase 0 — Inventaire, environnement et versions

**Statut : EN COURS** · **Priorité : critique** · **Branche : chore/anti-fragility-phase-0**

## Objectif
Établir une base technique vérifiable et reproductible. PHP 8.5 est la version maximale autorisée : PHP 8.6 et ultérieur doivent être refusés par Composer et exclus de la CI.

## Travail effectué
- [x] Branche de travail créée depuis main ; main et la production restent inchangées.
- [x] Inventaire initial de l'architecture, des routes, migrations, tests et workflow CI.
- [x] Risques initiaux et informations de production non vérifiables recensés.
- [x] composer.json : PHP limité à ~8.5.0 (>=8.5.0 et <8.6.0).
- [x] Contraintes des dépendances de framework et outils de développement actualisées vers les lignes stables connues.
- [x] Plateforme Composer fixée à PHP 8.5.0 et platform-check activé.
- [x] Workflow qualité déclenché sur cette branche et conservé sur PHP 8.5.
- [x] Protocole découpé en un fichier de suivi par phase.

## Travail restant
- [ ] Exécuter Composer avec PHP 8.5.x et régénérer composer.lock ; ne pas éditer ce fichier manuellement.
- [ ] Résoudre les conflits éventuels en conservant PHP ~8.5.0.
- [ ] Confirmer que les dépendances résolues sont les dernières versions stables compatibles avec PHP 8.5.
- [ ] Exécuter composer validate --strict, composer check-platform-reqs et composer audit.
- [ ] Exécuter PHPUnit et corriger les incompatibilités éventuelles avec PHPUnit 13.
- [ ] Vérifier les extensions nécessaires en local et sur l'hébergement.
- [ ] Confirmer sur ByetHost les versions PHP, MariaDB/MySQL et le commit déployé.
- [ ] Confirmer sauvegardes, restauration, tâches cron et rollback sans modifier la production.
- [ ] Vérifier le résultat complet de la CI sur cette branche.
- [ ] Reporter versions verrouillées, résultats, SHA de validation et blocages.

## Commandes à exécuter
Depuis PowerShell, à la racine du dépôt local :

```powershell
git fetch origin
git switch chore/anti-fragility-phase-0
git pull --ff-only origin chore/anti-fragility-phase-0

Set-Location .\htdocs
php -v
composer --version
composer update --with-all-dependencies --no-interaction
composer validate --strict
composer check-platform-reqs
composer audit --locked
composer test
php spark routes

Set-Location ..
git status --short
git diff --check
git add htdocs/composer.json htdocs/composer.lock
git commit -m 'build: update dependencies for PHP 8.5'
git push origin chore/anti-fragility-phase-0
```

Vérifier impérativement que php -v affiche PHP 8.5.x. Si plusieurs versions PHP sont installées, utiliser explicitement le binaire PHP 8.5 et le Composer associé. Ne pas exécuter Composer avec PHP 8.6.

## Critères de sortie
- Composer refuse PHP 8.4 et PHP 8.6 ; accepte PHP 8.5.x.
- composer.json et composer.lock sont synchronisés et reproductibles.
- Dépendances stables, compatibles et sans vulnérabilité connue non traitée.
- Tests et CI complète passent sous PHP 8.5.
- Versions et capacités de production confirmées ou consignées comme blocages.
- Aucune migration ni modification de données de production exécutée.

**État : non validée.** La régénération de composer.lock et les tests nécessitent une exécution réelle sur l'environnement PHP 8.5 du développeur.
