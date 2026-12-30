# Phase 6 — Observabilité et surveillance

**Statut : À FAIRE** · **Priorité : haute** · **Dépendance : phases 0 à 5**

## Objectif
Comprendre ce qui se passe en production sans exposer de données privées.

## Travail à faire
- [ ] Définir des logs structurés : date, niveau, environnement, route, identifiant de corrélation et résultat.
- [ ] Ajouter un identifiant de corrélation par requête.
- [ ] Centraliser les erreurs PHP et SQL utiles sans secrets.
- [ ] Suivre taux 4xx/5xx, exceptions, délais et échecs d'écriture.
- [ ] Surveiller disponibilité des routes critiques.
- [ ] Surveiller base, espace disque et tâches planifiées selon les capacités de l'hébergeur.
- [ ] Surveiller erreurs d'API externes et expirations de session.
- [ ] Définir des seuils d'alerte utiles, sans alerter sur chaque bruit de robot.
- [ ] Ajouter un health check ne révélant aucune information sensible.
- [ ] Vérifier la réception effective des alertes.
- [ ] Définir durée de conservation et purge automatique des logs.

## Indicateurs minimaux
- Disponibilité du site et routes critiques.
- Nombre de réponses 5xx.
- Temps médian et p95.
- Taux d'échec des opérations d'écriture.
- Échecs de connexion à la base et des tâches planifiées.
- Incidents ouverts/récurrents.
- Date de dernière sauvegarde et dernier test de restauration.

## Critères de sortie
- Pannes importantes déclenchant une alerte testée.
- Incident majeur relié à une requête.
- Logs sans secrets ni données personnelles superflues.
