# HelperBook — Plan produit et technique (index)

Logiciel de bureau d'aide à l'écriture de roman, basé sur la méthode Flocon (Snowflake) et d'autres outils (interviews de personnages, structure scène/séquelle, tableau de liège).
Stack : **NativePHP Desktop v2 + Laravel + Livewire**.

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

## 3. Lots

Les lots proches sont découpés en tickets d'une demi-journée à une journée. Les lots lointains restent volontairement grossiers et seront découpés au moment de les commencer (voir [méthode](docs/methode.md#5-planification-glissante)).

| Lot | Fichier | Thème | Tickets | Estimation |
|---|---|---|---|---|
| 0 | [lot-0-socle.md](docs/lots/lot-0-socle.md) | Socle : NativePHP, projets, sauvegarde, layout | 14 | 2 sem. |
| 1.1 | [lot-1-1-flocon.md](docs/lots/lot-1-1-flocon.md) | Assistant Flocon (moteur + étapes 1, 2, 4, 6) | 10 | 1,5 sem. |
| 1.2 | [lot-1-2-personnages.md](docs/lots/lot-1-2-personnages.md) | Personnages (+ étapes 3, 5, 7) | 9 | 1,5 sem. |
| 1.3 | [lot-1-3-interviews.md](docs/lots/lot-1-3-interviews.md) | Interviews de personnages | 8 | 1 sem. |
| 1.4 | [lot-1-4-lieux.md](docs/lots/lot-1-4-lieux.md) | Lieux | 7 | 1 sem. |
| 1.5 | [lot-1-5-notes.md](docs/lots/lot-1-5-notes.md) | Notes, épingles, capture rapide | 10 | 1,5 sem. |
| 1.6 | [lot-1-6-scenes-chapitrage.md](docs/lots/lot-1-6-scenes-chapitrage.md) | Scènes (+ étapes 8, 9) et chapitrage | 11 | 2 sem. |
| 1.7 | [lot-1-7-recherche-stabilisation.md](docs/lots/lot-1-7-recherche-stabilisation.md) | Recherche globale, stabilisation, installateur | 7 | 1 sem. |
| 2 | [lot-2-ecrire.md](docs/lots/lot-2-ecrire.md) | Éditeur par scène, objectifs, focus, révision | grossier | 3–4 sem. |
| 3 | [lot-3-produire.md](docs/lots/lot-3-produire.md) | Exports, compilation, snapshots | grossier | 3 sem. |
| 4 | [lot-4-analyser.md](docs/lots/lot-4-analyser.md) | Chronologie, présence, graphe, cartes | grossier | 4 sem. |
| 5 | [lot-5-optionnel.md](docs/lots/lot-5-optionnel.md) | IA, synchro, thèmes | idées | — |

**Ordre conseillé** : 0 → 1.1 → 1.2 → 1.3 → 1.4 → 1.5 → 1.6 → 1.7. Les lots 1.3, 1.4 et 1.5 sont indépendants entre eux et peuvent être faits dans n'importe quel ordre une fois 1.2 terminé.

## 4. Jalons

| Jalon | Fin de | Critère |
|---|---|---|
| **M0 — Ça tourne** | Lot 0 | Créer un roman, fermer l'app, rouvrir : tout est là. |
| **M1 — Squelette d'histoire** | Lot 1.2 | Pitch, structure en 3 actes, personnages principaux saisis. |
| **M2 — Concevoir le roman** | Lot 1.7 | Un auteur va de la phrase-pitch à une liste de chapitres complète, avec personnages interviewés, lieux décrits et idées épinglées, sans quitter l'app ni perdre de données. Installateur Windows disponible. |
| **M3 — Écrire** | Lot 2 | Premier jet rédigeable scène par scène. |

## 5. Suivi

- Chaque ticket a un identifiant (`L0-03`, `L1.2-05`…) et une case à cocher dans son fichier de lot.
- Branche git par ticket : `feat/L0-03-autosave`.
- Message de commit préfixé par l'identifiant : `L0-03 autosave avec debounce`.
