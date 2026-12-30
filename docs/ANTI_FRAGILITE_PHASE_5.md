# Phase 5 — Résilience aux pannes

**Statut : À FAIRE** · **Priorité : haute** · **Dépendance : phases 0 à 4**

## Objectif
Isoler les composants défaillants et préserver les fonctions essentielles.

## Travail à faire
- [ ] Lister les dépendances externes : TMDB, sources d'images, CDN, Cloudflare, mail, hébergement, base et cache.
- [ ] Définir pour chaque dépendance timeout, nombre de tentatives, backoff et comportement de repli.
- [ ] Ne pas réessayer automatiquement les opérations non idempotentes.
- [ ] Mettre en cache les données externes stables avec une durée explicite.
- [ ] Afficher un état dégradé compréhensible si une API est indisponible.
- [ ] Ne pas bloquer l'affichage des cartes enregistrées par une API externe.
- [ ] Borner appels réseau, concurrence et taille des réponses.
- [ ] Prévoir un comportement maîtrisé si le cache est indisponible.
- [ ] Vérifier sessions et base lors d'une indisponibilité temporaire.
- [ ] Isoler les tâches secondaires des requêtes utilisateur si pertinent.
- [ ] Ajouter des mécanismes de reprise pour les tâches interrompues.
- [ ] Éliminer boucles de retry, succès mensongers et chargements infinis.

## Exercices de panne
- API externe hors service ou lente.
- CDN inaccessible.
- Cache indisponible.
- Base lente ou momentanément indisponible.
- Session expirée pendant une action.
- Requête interrompue au milieu d'une transaction.

## Critères de sortie
- Une panne secondaire ne rend pas toute l'application inutilisable.
- Délais bornés et replis testés.
- Opérations critiques échouées reprises sans doublon.
