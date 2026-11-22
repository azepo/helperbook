# Lot 1.6 — Scènes (étapes 8, 9 du Flocon) et chapitrage

**Objectif** : passer du synopsis à une liste de scènes organisée en chapitres.
**Estimation** : 11 tickets, environ 2 semaines.

## Rappel : scène et séquelle (Dwight Swain)

| Unité | Composantes |
|---|---|
| **Scène** (action) | objectif → conflit → désastre |
| **Séquelle** (réaction) | réaction → dilemme → décision (qui donne l'objectif de la scène suivante) |

---

### L1.6-01 · Modèles `Scene` et `Chapter`  `S`
- [ ] **But** : stocker scènes et chapitres.
- **Tâches** : migrations `scenes`, `chapters`, `scene_character` ; enums `SceneStatus` (idée, esquissée, décrite, rédigée, révisée), `ScenePivot` ; relations POV, lieu, personnages présents, chapitre.
- **Dépend de** : lots 1.2 et 1.4

### L1.6-02 · Fiche scène  `M`
- [ ] **But** : décrire une scène complètement.
- **Tâches** : `Structure/SceneSheet` : titre, personnage point de vue, lieu, moment de l'histoire, personnages présents (le POV y est inclus d'office), bloc **scène** (objectif, conflit, désastre), bloc **séquelle** (réaction, dilemme, décision), description narrative, mots estimés, statut.
- **Accepté si** : le lieu affiche la scène (L1.4-07) ; le personnage affiche ses scènes.
- **Dépend de** : L1.6-01

### L1.6-03 · Calcul de l'acte  `S`
- [ ] **But** : savoir dans quel acte se trouve chaque scène ([D-04](../decisions.md)).
- **Tâches** : marquer une scène comme pivot (désastre 1, 2 ou 3), un seul pivot de chaque type ; `ActResolver` : Acte 1 / 2a / 2b / 3 selon la position dans l'ordre global (chapitres puis position) ; « non déterminé » si les pivots manquent.
- **Tests** : Unit avec différents placements de pivots.
- **Dépend de** : L1.6-01

### L1.6-04 · Étape 8 : liste des scènes (vue tableur)  `M`
- [ ] **But** : dresser la liste des scènes à partir du synopsis long.
- **Tâches** : `Structure/SceneList` : tableau éditable en place (titre, POV, lieu, acte, résumé court, mots estimés, statut) ; tri et filtre par colonne ; ajout d'une ligne au clavier (Entrée en fin de ligne) ; référence = étape 6 dans un panneau repliable.
- **Accepté si** : on peut saisir 20 scènes au clavier sans toucher la souris.
- **Dépend de** : L1.6-02, L1.6-03

### L1.6-05 · Étape 9 : description des scènes  `S`
- [ ] **But** : écrire la description narrative de chaque scène, à la suite.
- **Tâches** : vue qui enchaîne les scènes dans l'ordre (titre + POV + champ `narrative`) ; navigation précédente/suivante ; compteur de scènes décrites.
- **Dépend de** : L1.6-04

### L1.6-06 · Branchement Flocon des étapes 8 et 9  `S`
- [ ] **But** : « à revoir » et statut des étapes 8 et 9.
- **Tâches** : hash de contenu calculé à partir des scènes ; modifier l'étape 6 signale l'étape 8, modifier une scène signale l'étape 9 ; l'étape 10 affiche « Disponible au lot 2 » et le nombre de scènes prêtes.
- **Dépend de** : L1.6-05, L1.1-10

### L1.6-07 · Tableau de chapitrage  `M`
- [ ] **But** : organiser les scènes en chapitres.
- **Tâches** : `Structure/ChapterBoard` : une colonne par chapitre, une carte par scène (titre, POV en couleur, mots estimés) ; colonne « Non classées » ; glisser-déposer entre et dans les colonnes ; créer, renommer, réordonner, supprimer un chapitre (ses scènes retournent dans « Non classées ») ; un seul appel pour enregistrer un déplacement.
- **Accepté si** : 60 scènes et 25 chapitres restent fluides.
- **Dépend de** : L1.6-01

### L1.6-08 · Indicateurs par chapitre  `S`
- [ ] **But** : repérer les déséquilibres.
- **Tâches** : en tête de colonne : nombre de scènes, mots estimés (vs objectif du chapitre), personnages présents ; alerte quand deux chapitres consécutifs ont le même POV (désactivable).
- **Dépend de** : L1.6-07

### L1.6-09 · Repères des 3 désastres  `S`
- [ ] **But** : vérifier que la structure tient.
- **Tâches** : frise horizontale au-dessus du tableau ; position réelle des scènes pivots en % des mots estimés cumulés ; repères cibles à ~25 %, 50 %, 75 %.
- **Dépend de** : L1.6-03, L1.6-07

### L1.6-10 · Aide au découpage  `M`
- [ ] **But** : proposer un chapitrage de départ.
- **Tâches** : `ChapteringService` avec trois stratégies : une scène par chapitre ; scène + séquelle par chapitre ; nombre de mots cible par chapitre. Aperçu avant application ; n'agit que sur les scènes « Non classées », ou sur tout après confirmation ; annulable (on enregistre l'état précédent).
- **Tests** : Unit par stratégie.
- **Dépend de** : L1.6-07

### L1.6-11 · Notes « utilisées »  `S`
- [ ] **But** : relier une idée à la scène qui l'exploite.
- **Tâches** : glisser une note du panneau droit sur une scène → lien + statut « utilisée » ; section « Notes utilisées » sur la fiche scène ; active la validation de L1.5-03.
- **Dépend de** : L1.6-02, lot 1.5
