# HelperBook — Plan produit et technique (index)

Logiciel de bureau d'aide à l'écriture de roman, basé sur la méthode Flocon (Snowflake) et d'autres outils (interviews de personnages, structure scène/séquelle, tableau de liège).
Stack : **NativePHP Desktop v2 + Laravel + Livewire**, et **Givre**, un langage dédié qui décrit les données et les écrans de HelperBook et génère le code Laravel correspondant (voir § 3).

Ce fichier est la **porte d'entrée**. Le détail est dans `docs/`. La version d'origine du plan est archivée dans [docs/archive/plan-v0.md](docs/archive/plan-v0.md).

## 1. Vision

Un logiciel hors ligne qui accompagne l'auteur de l'idée en une phrase jusqu'au manuscrit découpé en chapitres.

- **Local d'abord** : un fichier par roman, aucun compte, aucun cloud.
- **Méthode guidante, pas enfermante** : on suit le Flocon pas à pas ou on navigue librement.
- **Tout est relié** : notes, personnages, lieux, scènes et chapitres se référencent entre eux.
- **Zéro perte** : sauvegarde continue et copies de secours.

## 2. Documents

| Document | Contenu |
|---|---|
| [docs/methode.md](docs/methode.md) | **Comment le logiciel est construit** : découpage, format des tickets, définition de terminé, boucle de travail avec Claude Code |
| [docs/architecture.md](docs/architecture.md) | NativePHP expliqué à un développeur PHP, couches, arborescence, conventions |
| [docs/modele-de-donnees.md](docs/modele-de-donnees.md) | Schéma SQLite, sources de vérité, index plein texte |
| [docs/decisions.md](docs/decisions.md) | Décisions prises (ADR) et décisions à trancher |
| [docs/langage/conception.md](docs/langage/conception.md) | Le langage Givre : syntaxe, règles vérifiées, cible de compilation |

## 3. Deux chantiers qui convergent : le socle et le langage

HelperBook se construit sur **deux voies** qui se rejoignent avant les fonctionnalités ([D-13](docs/decisions.md)) :

- **Le socle (lot 0)** : l'application elle-même. Fenêtre NativePHP, un fichier `.flocon` par roman, layout, autosauvegarde, copies de secours.
- **Le langage Givre (lot G)** : un compilateur écrit en PHP (`src/Givre/`) lit [givre/helperbook.givre](givre/helperbook.givre), qui décrit les itérations du Flocon et les fiches (personnage, lieu…), et **génère** les migrations, les modèles, les écrans de saisie et les textes d'interface.

Ce que l'on trouve où :

| Quoi | Où | Écrit par |
|---|---|---|
| Les règles du langage | `src/Givre/`, [conception](docs/langage/conception.md) | à la main (lot G) |
| La description de HelperBook | `givre/helperbook.givre` | à la main, au fil des lots |
| Le code généré : migrations, modèles, écrans, `lang/fr/givre.php` | `database/migrations/project/`, `app/`, `resources/`, `lang/` | `php artisan givre:build`, puis committé et relu |
| Le comportement : assistant, vue en cascade, « à revoir », recherche, éditeur… | `app/`, `resources/` | à la main (lots 1 et suivants) |

**Règle de croissance** : une construction n'entre dans Givre que si un écran de HelperBook l'utilise. Le langage ne se conçoit donc pas d'avance. Quand un lot de fonctionnalités a besoin de décrire quelque chose de nouveau (un lien entre fiches, une arborescence de lieux, les scènes…), il ouvre un ticket dans le lot G (G-06, G-07…), qui étend le langage puis le générateur.

```
            Socle (lot 0)                             Langage (lot G)
            ─────────────                             ───────────────
            L0-01 spike ✅                             G-01 analyseur ✅
              │                                        G-02 coloration VS Code ✅
            L0-02 outillage
              │
            L0-04 fichier .flocon ─────────────────►  G-03 générateur : données
              │                                         │
            L0-05 → L0-07 → L0-08 layout               │
                              │                         │
                            L0-09 autosave ───────────► G-04 générateur : écrans
                              │                         │
            L0-10 … L0-14                               G-05 textes d'interface
              │                                         │
              ▼                                         ▼
            M0 « Ça tourne »                          MG « HelperBook décrit en Givre »
                         \                           /
                          ▼                         ▼
                Lots 1.1 → 1.7 : chaque lot décrit ses données en Givre,
                étend le langage si besoin (G-06…), écrit le comportement à la main
```

## 4. Lots

Les lots proches sont découpés en tickets d'une demi-journée à une journée. Les lots lointains restent volontairement grossiers et seront découpés au moment de les commencer (voir [méthode](docs/methode.md#5-planification-glissante)).

| Lot | Fichier | Thème | Tickets | Estimation |
|---|---|---|---|---|
| 0 | [lot-0-socle.md](docs/lots/lot-0-socle.md) | Socle : NativePHP, projets, sauvegarde, layout | 14 (1 fait) | 2 sem. |
| G | [lot-g-langage.md](docs/lots/lot-g-langage.md) | Langage Givre : analyseur, coloration, générateur | 5 (2 faits) + à la demande | ~3 jours restants |
| 1.1 | [lot-1-1-flocon.md](docs/lots/lot-1-1-flocon.md) | Assistant Flocon (moteur + itérations « texte ») | 10, **à revoir** | 1,5 sem. |
| 1.2 | [lot-1-2-personnages.md](docs/lots/lot-1-2-personnages.md) | Personnages (+ étapes 3, 5, 7) | 9, **à revoir** | 1,5 sem. |
| 1.3 | [lot-1-3-interviews.md](docs/lots/lot-1-3-interviews.md) | Interviews de personnages | 8 | 1 sem. |
| 1.4 | [lot-1-4-lieux.md](docs/lots/lot-1-4-lieux.md) | Lieux | 7, **à revoir** | 1 sem. |
| 1.5 | [lot-1-5-notes.md](docs/lots/lot-1-5-notes.md) | Notes, épingles, capture rapide | 10 | 1,5 sem. |
| 1.6 | [lot-1-6-scenes-chapitrage.md](docs/lots/lot-1-6-scenes-chapitrage.md) | Scènes (+ étapes 8, 9) et chapitrage | 11 | 2 sem. |
| 1.7 | [lot-1-7-recherche-stabilisation.md](docs/lots/lot-1-7-recherche-stabilisation.md) | Recherche globale, stabilisation, installateur | 7 | 1 sem. |
| 2 | [lot-2-ecrire.md](docs/lots/lot-2-ecrire.md) | Éditeur par scène, objectifs, focus, révision | grossier | 3–4 sem. |
| 3 | [lot-3-produire.md](docs/lots/lot-3-produire.md) | Exports, compilation, snapshots | grossier | 3 sem. |
| 4 | [lot-4-analyser.md](docs/lots/lot-4-analyser.md) | Chronologie, présence, graphe, cartes | grossier | 4 sem. |
| 5 | [lot-5-optionnel.md](docs/lots/lot-5-optionnel.md) | IA, synchro, thèmes | idées | — |

**Ordre conseillé** :

1. **Lot 0 jusqu'à L0-04** : L0-02 → L0-04. C'est le chemin critique, il débloque le générateur.
2. **G-03 en parallèle de la suite du lot 0** (L0-05 à L0-09).
3. **G-04 puis G-05** dès que L0-08 (layout) et L0-09 (autosave) sont faits.
4. **Fin du lot 0** (L0-10 à L0-14). Jalons M0 et MG.
5. **Lots 1** : 1.1 → 1.2 → 1.3 → 1.4 → 1.5 → 1.6 → 1.7. Les lots 1.3, 1.4 et 1.5 sont indépendants entre eux et peuvent être faits dans n'importe quel ordre une fois 1.2 terminé.

### Lots 1.1, 1.2 et 1.4 à revoir avant de les commencer

Ils ont été écrits avant Givre et prévoient de coder à la main ce que le générateur produira :

| Ticket prévu | Devient |
|---|---|
| L1.1-01 Modèle `SnowflakeStep` | généré par G-03 ; clé = nom de l'itération ([D-18](docs/decisions.md)) |
| L1.1-05, L1.1-06 Étapes 1 et 2 | écrans « Résumé » et « Début, milieu, fin » générés par G-04 ([D-14](docs/decisions.md) : trois blocs au lieu de cinq phrases) |
| L1.1-07, L1.1-08 Étapes 4 et 6 | décrites en Givre comme itérations suivantes ; à redécouper selon D-14 |
| L1.2-01 Modèle `Character`, L1.2-03 Fiche personnage | générés par G-03 et G-04 |
| L1.4-01 Modèle `Location`, L1.4-02 Fiche lieu | générés par G-03 et G-04 |

Restent écrits à la main : l'assistant et sa frise, la vue en cascade, le signalement « à revoir », le compteur de mots, le portrait, les relations, l'arborescence des lieux, etc. La révision de ces lots se fait au moment de les commencer, avec ce que G-03 et G-04 auront appris.

## 5. Jalons

| Jalon | Fin de | Critère |
|---|---|---|
| **M0 — Ça tourne** | Lot 0 | Créer un roman, fermer l'app, rouvrir : tout est là. |
| **MG — HelperBook décrit en Givre** | Lot G (G-05) | Les écrans « Résumé », « Début, milieu, fin », « Personnage » et « Lieu », générés depuis `helperbook.givre`, s'ouvrent dans la fenêtre NativePHP et enregistrent la saisie. Ajouter un champ dans le `.givre` puis lancer `givre:build` le fait apparaître, sans perdre les données existantes. |
| **M1 — Squelette d'histoire** | Lot 1.2 | Pitch, structure en 3 actes, personnages principaux saisis. |
| **M2 — Concevoir le roman** | Lot 1.7 | Un auteur va de la phrase-pitch à une liste de chapitres complète, avec personnages interviewés, lieux décrits et idées épinglées, sans quitter l'app ni perdre de données. Installateur Windows disponible. |
| **M3 — Écrire** | Lot 2 | Premier jet rédigeable scène par scène. |

## 6. Suivi

**`php artisan plan:status`** calcule l'avancement à partir des fichiers de lots : progression par lot, tickets faisables maintenant, liens entre le logiciel et Givre, décisions à trancher. Détail : `plan:status 0`, `plan:status G`, `plan:status L0-04`. Graphe des dépendances, lisible sans distinguer les couleurs : `plan:status --mermaid > docs/suivi.md` (lots 0 et G ; ou `plan:status 1.1 1.2 --mermaid`, et `--reste` pour masquer les tickets faits).

- Chaque ticket a un identifiant (`L0-03`, `L1.2-05`, `G-03`…) et une case à cocher dans son fichier de lot.
- Branche git par ticket : `feat/L0-03-autosave`.
- Message de commit préfixé par l'identifiant : `L0-03 autosave avec debounce`.
