# Phase 3 — Intégrité des données et transactions

**Statut : À FAIRE** · **Priorité : critique** · **Dépendance : phases 0 à 2**

## Objectif
Préserver la cohérence des données lors d'erreurs, de requêtes concurrentes ou d'interruptions.

## Travail à faire
- [ ] Inventorier tables, relations, contraintes, index et migrations.
- [ ] Définir les invariants métier des comptes, cartes, catégories, favoris, signalements, communauté et messagerie.
- [ ] Repérer les opérations multi-écritures qui doivent être transactionnelles.
- [ ] Vérifier démarrage, commit, rollback et propagation des erreurs de chaque transaction.
- [ ] Ajouter contraintes SQL nécessaires après audit des données existantes.
- [ ] Tester courses concurrentes et doubles soumissions.
- [ ] Garantir l'idempotence des opérations pouvant être rejouées.
- [ ] Tester migrations sur base vierge et version représentative.
- [ ] Tester migrations ascendantes et retours arrière possibles.
- [ ] Exiger une sauvegarde vérifiée avant migration risquée.
- [ ] Tester imports, exports, suppressions et transferts.

## Tests attendus
- Erreur au milieu d'une opération multi-écritures.
- Deux requêtes concurrentes sur une ressource.
- Rejeu après timeout.
- Violation de clé étrangère ou contrainte unique.
- Migration sur base vierge et base anonymisée existante.

## Critères de sortie
- Aucune opération critique ne laisse d'état partiel.
- Les doublons sont empêchés au bon niveau.
- Migrations testées et documentées.
- Aucun changement destructif sans sauvegarde vérifiée.
