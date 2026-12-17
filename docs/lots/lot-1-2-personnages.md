# Lot 1.2 — Personnages (et étapes 3, 5, 7 du Flocon)

**Objectif** : fiches personnages complètes, reliées entre elles, et branchées sur le Flocon sans ressaisie.
**Jalon** : M1 — squelette d'histoire (pitch, 3 actes, personnages principaux).
**Estimation** : 9 tickets, environ 1,5 semaine.
**Dépend de** : lot 0, G-05 (jalon MG : modèle et fiche `Character` générés par Givre).
**Statut** : à revoir avant de commencer, écrit avant Givre (voir [plan.md § 4](../../plan.md#4-lots), D-19).

---

### L1.2-01 · Modèle `Character`  `S`
- [ ] **But** : stocker un personnage.
- **Tâches** : migration et modèle selon le [modèle de données](../modele-de-donnees.md) ; enums `CharacterRole` (protagoniste, antagoniste, allié, mentor, figure d'amour, autre) et `Importance` ; cast `bio` en objet de valeur (`physical`, `psychology`, `past`) ; observer d'indexation de recherche (branché en L1.7).
- **Dépend de** : lot 0

### L1.2-02 · Liste des personnages  `M`
- [ ] **But** : voir et créer les personnages.
- **Tâches** : `Characters/Index` : cartes (portrait, nom, rôle, résumé 1 phrase) ; filtre par importance ; création rapide (nom seul) ; réordonnancement par glisser-déposer ; suppression avec confirmation (et avertissement si le personnage est utilisé dans des scènes).
- **Dépend de** : L1.2-01

### L1.2-03 · Fiche personnage : identité et champs Flocon  `M`
- [ ] **But** : remplir un personnage.
- **Tâches** : `Characters/Sheet` avec onglets **Identité** (nom, surnom, âge, rôle, importance), **Flocon** (motivation, objectif, conflit, révélation, résumés 1 phrase / 1 paragraphe / synopsis), **Profil** (physique, psychologie, passé), **Relations**, **Interviews** (vide jusqu'au lot 1.3) ; autosave sur chaque champ.
- **Dépend de** : L1.2-02

### L1.2-04 · Portrait  `S`
- [ ] **But** : associer une image au personnage.
- **Tâches** : modèle `Media` (BLOB) ; import par dialogue natif ; redimensionnement à 1 024 px maximum (Intervention Image ou GD) ; route `/media/{id}` qui sert l'image avec cache ; retirer le portrait.
- **Accepté si** : une image de 8 Mo est réduite et s'affiche ; le roman reste un seul fichier.
- **Dépend de** : L1.2-03 · **Décision** : [D-03](../decisions.md). `Media` est réutilisé par les lieux (L1.4-05).

### L1.2-05 · Relations entre personnages  `M`
- [ ] **But** : savoir qui est quoi pour qui.
- **Tâches** : onglet Relations : ajouter (personnage cible, type : famille, amour, amitié, rivalité, hiérarchie, autre ; description) ; une relation A → B s'affiche aussi sur la fiche de B ; supprimer.
- **Accepté si** : impossible de créer une relation d'un personnage vers lui-même ; pas de doublon même type.
- **Dépend de** : L1.2-03

### L1.2-06 · Étape 3 du Flocon : fiches courtes  `M`
- [ ] **But** : créer les personnages depuis l'assistant, sans ressaisie ([D-02](../decisions.md)).
- **Tâches** : l'étape 3 affiche un tableau des personnages principaux (nom, arc, motivation, objectif, conflit, révélation, résumé 1 phrase) éditable en place ; bouton « Ajouter un personnage » ; référence = étape 2. Les éditions modifient directement `characters`.
- **Accepté si** : un personnage créé à l'étape 3 apparaît dans la liste des personnages, et inversement.
- **Dépend de** : L1.2-03, lot 1.1

### L1.2-07 · Étape 5 : synopsis des personnages  `S`
- [ ] **But** : raconter l'histoire du point de vue de chaque personnage principal.
- **Tâches** : une page par personnage principal (champ `synopsis`) ; navigation entre personnages ; référence = sa fiche courte.
- **Dépend de** : L1.2-06

### L1.2-08 · Étape 7 : fiches complètes  `S`
- [ ] **But** : approfondir chaque personnage.
- **Tâches** : vue de synthèse : pour chaque personnage, taux de remplissage de la fiche (champs non vides), nombre d'interviews, lien vers la fiche ; l'étape est « validable » à la main.
- **Dépend de** : L1.2-07

### L1.2-09 · « À revoir » pour les étapes 3, 5, 7  `S`
- [ ] **But** : brancher les étapes « vues » sur le mécanisme de L1.1-10.
- **Tâches** : le contenu des étapes 3, 5, 7 servant au hash est calculé à partir des personnages ; modifier un champ Flocon d'un personnage peut signaler l'étape 5 puis la 7.
- **Tests** : Feature de propagation 2 → 3 → 5 → 7.
- **Dépend de** : L1.2-08, L1.1-10
