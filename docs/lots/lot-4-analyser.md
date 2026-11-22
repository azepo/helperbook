# Lot 4 — Analyser

> **Découpage grossier.** Découpé en tickets pendant le lot 3.

**Objectif** : donner du recul sur l'histoire.
**Estimation** : 4 semaines.

## Capacités attendues

1. **Chronologie** : date ou moment de chaque scène dans l'histoire (≠ ordre de lecture) ; frise ; détection des incohérences (un personnage à deux endroits au même moment).
2. **Présence des personnages par chapitre** : matrice personnages × chapitres (POV / présent / mentionné), basée sur `scene_character` et `mentions`.
3. **Graphe des relations** : visualisation de `character_relations` (bibliothèque JS embarquée, par ex. Cytoscape.js) ; filtre par type de relation.
4. **Cartes** : image de fond importée (carte dessinée), lieux placés par clic ; navigation carte → fiche lieu.
5. **Statistiques** : mots par chapitre, équilibre des POV, rythme scène/séquelle.

## Remarque

Ce lot ne crée presque pas de données nouvelles : il **exploite** celles des lots 1 et 2. C'est une conséquence directe de la règle « une seule source de vérité » ([D-02](../decisions.md)).
