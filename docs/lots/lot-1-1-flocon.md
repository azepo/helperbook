# Lot 1.1 — Assistant Flocon (moteur et étapes « texte »)

**Objectif** : l'assistant en 10 étapes, avec les étapes qui ne portent que du texte (1, 2, 4, 6). Les étapes 3, 5, 7 arrivent avec le lot 1.2 et les étapes 8, 9 avec le lot 1.6 : elles s'appuient sur le même moteur.
**Estimation** : 10 tickets, environ 1,5 semaine.
**Dépend de** : lot 0, G-05 (jalon MG : les écrans des itérations sont générés par Givre).
**Statut** : à revoir avant de commencer, écrit avant Givre (voir [plan.md § 4](../../plan.md#4-lots), D-14, D-18, D-19).

## Rappel de la méthode

| # | Étape | Saisie | Développe | Implémentée en |
|---|---|---|---|---|
| 1 | Résumé en une phrase | ~15 mots, compteur | — | 1.1 |
| 2 | Résumé en un paragraphe | 5 champs : situation, désastre 1, 2, 3, fin | 1 | 1.1 |
| 3 | Fiches personnages courtes | Nom, arc, motivation, objectif, conflit, révélation, résumé 1 phrase | 2 | 1.2 |
| 4 | Synopsis d'une page | 5 paragraphes, un par phrase de l'étape 2 | 2 | 1.1 |
| 5 | Synopsis des personnages | Une page par personnage principal | 3 | 1.2 |
| 6 | Synopsis de 4 pages | Une page par paragraphe de l'étape 4 | 4 | 1.1 |
| 7 | Fiches personnages complètes | Fiche détaillée + interviews | 5 | 1.2 / 1.3 |
| 8 | Liste des scènes | Tableau de scènes | 6 | 1.6 |
| 9 | Description des scènes | Description narrative par scène | 8 | 1.6 |
| 10 | Premier jet | Lien vers la rédaction | 9 | lot 2 |

La colonne « Développe » est le **graphe de dépendances** utilisé pour la vue en cascade et le signalement « à revoir ».

---

### L1.1-01 · Modèle `SnowflakeStep`  `S`
- [ ] **But** : stocker statut et contenu des étapes.
- **Tâches** : migration ; modèle avec cast `content` en tableau, enum `StepStatus` ; les 10 lignes sont créées à la création du roman ; constante `SnowflakeService::DEPENDS_ON` (graphe ci-dessus).
- **Accepté si** : un nouveau roman contient 10 étapes « à faire ».
- **Dépend de** : lot 0

### L1.1-02 · Assistant et frise de progression  `M`
- [ ] **But** : voir où on en est dans la méthode.
- **Tâches** : composant `Snowflake/Wizard` (route `/flocon/{step}`) ; `StepTimeline` : 10 pastilles avec statut (à faire / en cours / validée / à revoir) ; boutons précédent/suivant ; navigation libre par clic sur la frise.
- **Accepté si** : on peut aller directement à n'importe quelle étape ; le statut s'affiche correctement.
- **Dépend de** : L1.1-01

### L1.1-03 · Gabarit commun d'étape  `M`
- [ ] **But** : toutes les étapes ont la même présentation.
- **Tâches** : composant Blade `<x-snowflake.step>` avec emplacements : consigne, exemple (repliable), zone de saisie, référence (contenu de l'étape développée, en lecture seule) ; consignes et exemples dans `lang/fr/snowflake.php` ; bouton « Valider l'étape ».
- **Accepté si** : modifier une consigne dans `lang/fr` change l'affichage sans toucher au code.
- **Dépend de** : L1.1-02

### L1.1-04 · Service `WordCounter`  `S`
- [ ] **But** : un seul comptage de mots pour toute l'app (étapes, scènes, chapitres, lot 2).
- **Tâches** : comptage français (apostrophes « l'homme » = 2 mots, traits d'union = 1 mot, ponctuation ignorée) ; accepte du texte brut ou du JSON TipTap.
- **Tests** : Unit avec une dizaine de cas.
- **Dépend de** : —

### L1.1-05 · Étape 1 : la phrase  `S`
- [ ] **But** : écrire le pitch.
- **Tâches** : champ texte autosauvé ; compteur de mots en direct ; indication douce au-delà de 25 mots (pas de blocage).
- **Accepté si** : texte conservé après redémarrage ; compteur juste.
- **Dépend de** : L1.1-03, L1.1-04

### L1.1-06 · Étape 2 : le paragraphe en 5 phrases  `S`
- [ ] **But** : poser la structure en 3 actes.
- **Tâches** : 5 champs libellés (situation, désastre 1, désastre 2, désastre 3, fin) ; référence = étape 1 ; aperçu du paragraphe recomposé.
- **Dépend de** : L1.1-05

### L1.1-07 · Étape 4 : synopsis d'une page  `M`
- [ ] **But** : développer chaque phrase de l'étape 2 en un paragraphe.
- **Tâches** : 5 blocs ; au-dessus de chaque bloc, la phrase source de l'étape 2 ; un bloc vide est pré-rempli par sa phrase source ; compteur de mots total (cible indicative : ~1 page, 400 mots).
- **Accepté si** : modifier une phrase de l'étape 2 ne réécrit **pas** un bloc déjà saisi.
- **Dépend de** : L1.1-06

### L1.1-08 · Étape 6 : synopsis de 4 pages  `S`
- [ ] **But** : développer chaque paragraphe de l'étape 4 en une page.
- **Tâches** : même mécanisme que L1.1-07 appliqué à l'étape 4 → 5 blocs (cible ~4 pages, 1 600 mots). Factoriser le mécanisme de « bloc développé » commun aux étapes 4 et 6.
- **Dépend de** : L1.1-07

### L1.1-09 · Vue en cascade  `M`
- [ ] **But** : écrire l'étape N en voyant l'étape N-1 qu'elle développe, bloc à bloc.
- **Tâches** : composant `CascadeView` en deux colonnes ; alignement des blocs correspondants (phrase 2 en face du paragraphe 2) ; bascule « vue simple / vue en cascade » mémorisée.
- **Accepté si** : sur les étapes 4 et 6, chaque bloc est aligné avec sa source.
- **Dépend de** : L1.1-08

### L1.1-10 · Signalement « à revoir »  `M`
- [ ] **But** : savoir quelles étapes sont à reprendre quand on change une étape amont.
- **Tâches** :
  - À la validation d'une étape, mémoriser un hash du contenu de sa source (`reviewed_source_hash`).
  - Quand une étape change, `SnowflakeService` marque `needs_review` les étapes qui en dépendent **et sont validées**, de façon transitive (2 → 4 → 6).
  - Bouton « Marquer comme revue » ; pastille orange sur la frise.
  - Le mécanisme accepte des étapes « vues » (3, 5, 8…) qui seront branchées plus tard.
- **Accepté si** : modifier l'étape 2 signale 4 et 6 si elles sont validées, et rien si elles sont « à faire ».
- **Tests** : Unit sur le graphe et la propagation.
- **Dépend de** : L1.1-01, L1.1-08
