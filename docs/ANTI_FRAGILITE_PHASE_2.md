# Phase 2 — Qualité, tests et intégration continue

**Statut : À FAIRE** · **Priorité : critique** · **Dépendance : phases 0 et 1**

## Objectif
Détecter les régressions avant fusion et rendre les contrôles reproductibles.

## Travail à faire
- [ ] Définir les versions stables de PHP, Composer, Node et outils.
- [ ] Versionner les dépendances JS de test dans package.json et package-lock.json.
- [ ] Mettre à jour les actions GitHub vers des versions maintenues et épinglées.
- [ ] Supprimer les déclencheurs push de branches obsolètes et couvrir les branches de travail.
- [ ] Ajouter PHPStan et PHP-CS-Fixer en mode vérification sans correction automatique.
- [ ] Définir progressivement les niveaux PHPStan.
- [ ] Compléter tests unitaires, intégration, routes, permissions et DOM.
- [ ] Ajouter tests critiques favoris, messagerie, signalements, maintenance, sessions et administration.
- [ ] Vérifier SQLite et les différences avec MariaDB/MySQL.
- [ ] Rendre formatage et contrôles JS/CSS reproductibles.
- [ ] Configurer la protection de main : PR obligatoire, CI requise, interdiction de force-push.
- [ ] Configurer concurrence des workflows et annulation des exécutions obsolètes.
- [ ] Publier un rapport de tests exploitable.

## Tests attendus
- Échec volontaire d'un test : CI rouge.
- Erreur de syntaxe PHP/JS/CSS : CI rouge.
- Erreur d'analyse statique : CI rouge.
- PR sans contrôles verts : fusion bloquée.
- Installation propre à partir des fichiers de verrouillage.

## Critères de sortie
- CI reproductible et bloquante.
- Dépendances verrouillées et auditées.
- Analyses statiques et tests critiques exécutés.
- Protection de main vérifiée.
