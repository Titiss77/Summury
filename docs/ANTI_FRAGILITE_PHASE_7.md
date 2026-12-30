# Phase 7 — Sauvegardes et reprise après sinistre

**Statut : À FAIRE** · **Priorité : critique** · **Dépendance : phases 0 à 6**

## Objectif
Restaurer les données et le service après perte ou corruption.

## Travail à faire
- [ ] Définir le périmètre : base, fichiers utilisateurs, configuration, assets, dépôts Git et tâches planifiées.
- [ ] Définir RPO (perte de données maximale acceptable) et RTO (temps maximal de remise en service).
- [ ] Identifier les mécanismes de sauvegarde disponibles chez l'hébergeur.
- [ ] Automatiser les sauvegardes selon les capacités réelles de l'hébergement.
- [ ] Stocker une copie séparée de la production.
- [ ] Chiffrer les sauvegardes contenant des données personnelles.
- [ ] Limiter les accès et documenter la rétention.
- [ ] Vérifier automatiquement date, taille et intégrité des sauvegardes.
- [ ] Tester une restauration complète dans un environnement isolé.
- [ ] Documenter dépendances, étapes, secrets nécessaires et procédure de reprise.
- [ ] Conserver une sauvegarde vérifiée avant toute migration risquée.

## Critères de sortie
- Restauration complète réalisée avec succès.
- Temps réel de restauration mesuré.
- RPO/RTO documentés et réalistes.
- Aucun test de restauration ne cible la base de production.
