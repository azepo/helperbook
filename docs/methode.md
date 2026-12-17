# Méthode de travail

Ce document répond à la question : *comment s'organise la création d'un logiciel avec un assistant de code comme Claude Code ?*
Il décrit à la fois ce que fait Claude et pourquoi, pour que le processus soit lisible et reproductible.

## 1. Le principe directeur : réduire l'incertitude par petits pas

Un assistant de code travaille bien quand chaque demande est **petite, vérifiable et autonome**. Ce n'est pas très différent d'une équipe humaine, mais c'est plus critique : l'assistant ne garde pas la mémoire d'une session à l'autre, hors de ce qui est écrit dans le dépôt. **Le dépôt est la mémoire du projet.** D'où l'importance de ces fichiers `docs/`.

Trois niveaux de découpage :

| Niveau | Taille | Rôle | Exemple |
|---|---|---|---|
| **Lot** | 1 à 2 semaines | Livre une capacité utilisable de bout en bout | Lot 1.4 — Lieux |
| **Ticket** | ½ à 1 jour | Une unité de travail testable, une branche, une PR | L1.4-03 — Arborescence des lieux |
| **Tâche** | < 1 h | Une étape à l'intérieur d'un ticket | Écrire la migration `locations` |

Un ticket qui dépasse une journée est trop gros : il faut le redécouper.

## 2. Format d'un ticket

```markdown
### L1.4-03 · Arborescence des lieux  `M`
- [ ] **But** : une phrase, côté utilisateur.
- **Tâches** : liste courte, côté code.
- **Accepté si** : critères observables (ce que l'on vérifie à la main ou par test).
- **Tests** : ce qui est automatisé.
- **Dépend de** : identifiants des tickets requis.
```

Ce format est lu par `php artisan plan:status` : garder le titre `### ID · Titre  `S``, la case à cocher et la ligne « Dépend de » (identifiants de tickets, `lot X`, décisions `D-xx` ; ce qui suit le premier « · » ou la première fin de phrase est un commentaire). L'en-tête d'un lot peut porter `**Dépend de** :` (vaut pour tous ses tickets), `**Jalon** :` et `**Statut** :` (lot à revoir).

Tailles : `S` ≈ ½ journée, `M` ≈ 1 journée. Il n'y a pas de `L` : un ticket `L` se redécoupe.

Les **critères d'acceptation** sont la partie la plus importante. Ils permettent à l'assistant de savoir quand il a fini, et à l'humain de vérifier sans relire tout le code.

## 3. La boucle de travail sur un ticket

C'est la boucle à appliquer avec Claude Code, ticket par ticket :

1. **Contexte** : « Lis `plan.md`, `docs/architecture.md` et le ticket L1.4-03. » L'assistant charge ce dont il a besoin, pas tout le dépôt.
2. **Plan court** : l'assistant propose les fichiers à créer ou modifier. L'humain valide ou corrige. C'est ici que se rattrapent 80 % des malentendus, et ça coûte peu.
3. **Tests d'abord quand c'est possible** : écrire le test Pest qui traduit les critères d'acceptation, le voir échouer.
4. **Implémentation** en petites étapes, en lançant les tests à chaque étape.
5. **Vérification** : tests verts, `pint` (formatage), lancement de l'app pour les points visuels.
6. **Mise à jour de la doc** : cocher le ticket ; si une décision a été prise en route, l'ajouter à `docs/decisions.md`.
7. **Commit** préfixé par l'identifiant du ticket.

Ce qu'il vaut mieux éviter de demander : « fais le lot 1 ». Le contexte nécessaire est trop large, les erreurs s'accumulent sans point de contrôle, et la revue devient impossible.

## 4. Définition de terminé (pour tout ticket)

- [ ] Les critères d'acceptation sont vérifiés.
- [ ] Les tests Pest passent (`php artisan test`).
- [ ] Le code est formaté (`vendor/bin/pint`).
- [ ] Les textes d'interface sont dans `lang/fr/`, pas en dur.
- [ ] La logique métier est dans `app/Services/` ou `app/Actions/`, pas dans les composants Livewire.
- [ ] Aucune donnée ne peut être perdue (pas d'état uniquement côté navigateur).
- [ ] Le ticket est coché dans son fichier de lot.

## 5. Planification glissante

Les lots 0 et 1 sont découpés finement parce qu'ils sont proches et que leur contenu est bien compris. Les lots 2 à 5 ne le sont **pas encore**, volontairement :

- ce qu'on apprendra en faisant le lot 1 (performances de Livewire dans Electron, format de stockage du texte riche, ergonomie réelle) changera leur conception ;
- découper trop tôt crée de faux engagements et du travail jeté.

Règle : **on découpe un lot en tickets au moment de commencer le lot précédent.** Par exemple, le lot 2 sera découpé pendant le lot 1.6.

## 6. Gérer les risques tôt

Les tickets à risque technique sont placés **au début** du lot 0, sous forme de *spikes* (prototypes jetables qui répondent à une question) :

- NativePHP fonctionne-t-il dans l'environnement de dev (WSL) ? (L0-01)
- Peut-on changer de base SQLite à chaud ? (L0-04)
- Le raccourci global et une seconde fenêtre fonctionnent-ils ? (L0-12)

Si un spike échoue, on le sait en deux jours, pas en deux mois.

## 7. Tests et natif

Dusk pilote un **navigateur Chrome**, pas la fenêtre Electron. Conséquences :

- Les appels NativePHP (fenêtres, dialogues, notifications) passent par des interfaces de `app/Native/`. En test, on les remplace par des doublures (*fakes*).
- Les parcours critiques sont testés par Dusk sur l'application web servie par `php artisan serve`.
- Les comportements purement natifs (raccourci global, menus) sont vérifiés **à la main** à chaque jalon, avec une liste de contrôle (voir L1.7-05).

## 8. Rôle de l'humain

L'assistant écrit le code ; l'humain reste responsable de :

- **trancher** les décisions produit ([decisions.md](decisions.md)) ;
- **valider le plan** de chaque ticket avant l'implémentation ;
- **essayer l'app** à chaque fin de lot, en tant qu'auteur : c'est le seul test qui dit si le logiciel aide vraiment à écrire.
