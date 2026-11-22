# Lot 2 — Écrire

> **Découpage grossier, volontairement.** Ce lot sera découpé en tickets lors de L1.7-07 (voir [planification glissante](../methode.md#5-planification-glissante)).

**Objectif** : rédiger le premier jet (étape 10 du Flocon) scène par scène.
**Jalon** : M3. **Estimation** : 3–4 semaines.

## Capacités attendues

1. **Éditeur par scène** : réutilise `x-rich-text` (L1.5-02) ; champ `scenes.body` ; à côté, en référence repliable : description narrative, scène/séquelle, notes liées, fiche du POV.
2. **Lecture continue** : enchaîner les scènes d'un chapitre ou du roman entier dans une vue défilante, modifiable.
3. **Objectifs de mots** : par session, par jour, par scène, par chapitre, pour le roman ; historique quotidien (table `writing_sessions`).
4. **Mode focus** : plein écran, interface masquée, paragraphe courant mis en avant, machine à écrire (ligne courante centrée).
5. **Statuts de révision** : premier jet → relu → révisé → final ; commentaires dans la marge (annotations TipTap).
6. **Étape 10** : l'étape devient « en cours » à la première scène rédigée, avec une progression en mots.

## Questions à résoudre au moment du découpage

- Stockage du texte : une scène par ligne suffit-elle pour des scènes longues (performances de l'autosave) ?
- Faut-il un historique d'annulation au-delà de la session (lien avec les snapshots du lot 3) ?
- Correcteur orthographique : celui de Chromium suffit-il en français ?

## Risques

- Autosave d'un long texte toutes les secondes via Livewire : mesurer la taille des échanges ; envisager l'envoi de différences ou un endpoint dédié.
