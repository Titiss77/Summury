# Phase 8 — Déploiement et retour arrière

**Statut : À FAIRE** · **Priorité : critique** · **Dépendance : phases 0 à 7**

## Objectif
Éviter qu'une mise en production transforme une correction en panne.

## Processus obligatoire
1. Créer une branche depuis main à jour.
2. Décrire le problème, l'objectif et les critères d'acceptation.
3. Ajouter les tests de non-régression.
4. Développer une modification limitée.
5. Lancer les contrôles locaux.
6. Pousser la branche et attendre la CI complète.
7. Examiner le diff et les migrations.
8. Tester en préproduction si disponible.
9. Vérifier les parcours utilisateur principaux.
10. Créer une pull request.
11. Fusionner uniquement si les contrôles requis sont verts.
12. Déployer un commit identifié.
13. Vérifier routes critiques et logs après publication.
14. En cas de régression, revenir au commit précédent ou appliquer le rollback documenté.
15. Enregistrer résultat et actions correctives.

## Travail à faire
- [ ] Documenter environnements et méthode de déploiement ByetHost.
- [ ] Identifier précisément le commit de production.
- [ ] Définir contrôles pré-déploiement et post-déploiement.
- [ ] Documenter migrations compatibles entre ancienne et nouvelle version.
- [ ] Interdire les migrations destructives sans sauvegarde vérifiée.
- [ ] Tester rollback applicatif et stratégie de restauration de base.
- [ ] Enregistrer chaque version déployée et son résultat.

## Critères de sortie
- Chaque déploiement est traçable.
- Retour arrière documenté et testé.
- Production vérifiée après chaque mise à jour.
- Aucun déploiement automatique non autorisé.
