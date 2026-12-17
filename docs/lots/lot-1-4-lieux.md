# Lot 1.4 — Lieux

**Objectif** : des lieux hiérarchisés, décrits par les sens, reliés aux personnages et aux scènes.
**Estimation** : 7 tickets, environ 1 semaine.
**Dépend de** : lot 0, G-05 (jalon MG : modèle et fiche `Location` générés par Givre).
**Statut** : à revoir avant de commencer, écrit avant Givre (voir [plan.md § 4](../../plan.md#4-lots), D-19).

---

### L1.4-01 · Modèle `Location`  `S`
- [ ] **But** : stocker un lieu et sa hiérarchie.
- **Tâches** : migration et modèle ; enum `LocationType` (pays, région, ville, quartier, bâtiment, pièce, nature, autre) ; relations `parent` / `children` ; cast `senses`.
- **Accepté si** : impossible de rendre un lieu parent de l'un de ses descendants (pas de cycle).
- **Tests** : Unit sur la détection de cycle.
- **Dépend de** : lot 0

### L1.4-02 · Fiche lieu  `M`
- [ ] **But** : décrire un lieu.
- **Tâches** : `Locations/Sheet` : nom, type, lieu parent (sélecteur), description, histoire et signification dans le récit ; fil d'Ariane (Pays > Ville > Maison > Cuisine).
- **Dépend de** : L1.4-01

### L1.4-03 · Arborescence des lieux  `M`
- [ ] **But** : naviguer dans la géographie du roman.
- **Tâches** : `Locations/Tree` : arbre dépliable (état mémorisé) ; création d'un sous-lieu en place ; déplacement par glisser-déposer (changement de parent et d'ordre) ; suppression : choix entre supprimer les enfants ou les rattacher au parent.
- **Dépend de** : L1.4-02

### L1.4-04 · Description sensorielle guidée  `S`
- [ ] **But** : aider à rendre un lieu vivant.
- **Tâches** : 5 champs (vue, sons, odeurs, toucher, ambiance), chacun avec une question d'aide (« Qu'entend-on la nuit ? ») dans `lang/fr/locations.php` ; indicateur de complétude.
- **Dépend de** : L1.4-02

### L1.4-05 · Galerie d'images de référence  `S`
- [ ] **But** : garder des images d'inspiration.
- **Tâches** : réutiliser `Media` (L1.2-04) ; import multiple ; légende ; réordonner ; affichage en grand au clic.
- **Dépend de** : L1.4-02, L1.2-04

### L1.4-06 · Personnages associés  `S`
- [ ] **But** : savoir qui vit ou fréquente un lieu.
- **Tâches** : table `character_location` ; sélection multiple sur la fiche lieu ; affichage réciproque sur la fiche personnage.
- **Dépend de** : L1.4-02, lot 1.2

### L1.4-07 · Scènes qui s'y déroulent  `S`
- [ ] **But** : voir les scènes d'un lieu (automatique).
- **Tâches** : section en lecture seule sur la fiche lieu, alimentée par `scenes.location_id` ; inclure les scènes des sous-lieux (case à cocher).
- **Dépend de** : L1.6-01. **À faire pendant le lot 1.6** si ce lot-ci est fait avant.
