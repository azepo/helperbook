# Givre : conception du langage

> Statut : **v0, brouillon de travail**. Ce document grandit en même temps que le langage. Chaque version du langage ajoute une section ; rien n'est supprimé, une règle qui change est barrée et remplacée.

## 1. Pourquoi un langage

Givre n'a pas d'autre objectif que **livrer HelperBook**. C'est la règle qui guide toute la conception :

> Une construction n'entre dans le langage que si un écran ou une fonctionnalité de HelperBook l'utilise dans la même itération.

Le nom vient de la méthode Flocon : le givre, c'est l'eau qui cristallise peu à peu en flocon, comme une histoire qui se précise d'itération en itération. L'extension des fichiers est `.givre`, pour ne pas la confondre avec `.flocon`, le fichier d'un roman (voir [D-03](../decisions.md)).

## 2. Principe de fonctionnement

Givre est **compilé vers du PHP**, comme TypeScript est compilé vers JavaScript. Le code produit est du Laravel ordinaire, que NativePHP livre comme le reste de l'application.

```mermaid
flowchart LR
    S["givre/*.givre<br/>(source)"] --> L["Analyseur lexical<br/>Lexer"]
    L -->|jetons| P["Analyseur syntaxique<br/>Parser"]
    P -->|arbre syntaxique| C["Vérificateur<br/>Checker"]
    C -->|arbre validé| G["Générateur<br/>(G-03 et suivants)"]
    G --> O["PHP / Blade / lang/fr<br/>migrations, modèles, écrans"]
    O --> N["Laravel + NativePHP"]
```

| Étape | Entrée | Sortie | Ticket |
|---|---|---|---|
| Analyse lexicale | texte du fichier | liste de jetons (mot-clé, nom, chaîne, nombre, symbole) | G-01 |
| Analyse syntaxique | jetons | arbre syntaxique (AST) | G-01 |
| Vérification | AST | liste de diagnostics (erreurs avec ligne et colonne) | G-01 |
| Génération | AST vérifié | fichiers PHP et Blade | G-03 et suivants |

Choix techniques :

- **Le compilateur est écrit en PHP**, dans `src/Givre/` (espace de noms `Givre\`). Il ne dépend pas de Laravel : il pourra un jour devenir un paquet séparé.
- **Seule la commande `php artisan givre:check` dépend de Laravel**. Elle sert de point d'entrée.
- **Le code généré sera relu et versionné.** On peut le lire, le déboguer, et revenir en arrière.
- ~~Noms de classes en anglais (convention du dépôt), **mots-clés et messages d'erreur en français** : le langage s'adresse à l'auteur du logiciel, qui pense son domaine en français.~~
- **Tout le langage est en anglais** (mots-clés, types, arguments, noms), comme le code et la base de données. Seuls les **libellés** entre guillemets sont du texte destiné à l'écran, en français, et passent par les traductions. Les messages d'erreur du compilateur restent en français (voir [D-17](../decisions.md)).

## 3. Ce que le langage doit décrire en v0

Les écrans demandés pour les premières itérations :

| Itération | Écran | Contenu |
|---|---|---|
| 1 | Résumé | L'histoire en quelques lignes |
| 2 | Structure | Trois blocs de quelques lignes : début, milieu, fin. Développe l'itération 1 |
| — | Fiche personnage | Nom, importance, objectif, conflit, description |
| — | Fiche lieu | Nom, description, ambiance |

On va ensuite « de plus en plus dans le détail » : chaque nouvelle itération en **développe** une précédente. Cette relation est donc une construction du langage (`develops`) dès la v0. Elle servira à la vue en cascade et au signalement « à revoir » du [lot 1.1](../lots/lot-1-1-flocon.md).

Le découpage en trois blocs remplace, pour l'itération 2, les cinq phrases de la méthode d'origine (voir [D-14](../decisions.md)).

## 4. Exemple complet

Le fichier [givre/helperbook.givre](../../givre/helperbook.givre) décrit les écrans de la v0 :

```givre
// L'histoire en quelques lignes.
iteration Summary "Résumé de l'histoire" {
    instruction "Racontez votre histoire en quelques lignes : qui, que veut-il, qu'est-ce qui l'en empêche."
    field summary "Résumé" : text(lines: 3..6) required
}

// Le résumé développé en trois blocs.
iteration Structure "Début, milieu, fin" develops Summary {
    instruction "Développez votre résumé en trois blocs de quelques lignes."
    field beginning "Début"  : text(lines: 3..6)
    field middle    "Milieu" : text(lines: 3..6)
    field end       "Fin"    : text(lines: 3..6)
}

sheet Character "Personnage" {
    field name        "Nom"         : line required
    field importance  "Importance"  : choice(main "Principal", secondary "Secondaire", minor "Figurant")
    field goal        "Objectif"    : text(lines: 2..4)
    field conflict    "Conflit"     : text(lines: 2..4)
    field description "Description" : text
}

sheet Location "Lieu" {
    field name        "Nom"         : line required
    field description "Description" : text
    field atmosphere  "Ambiance"    : text(lines: 2..4)
}
```

## 5. Syntaxe

### 5.1 Lexique

| Élément | Règle | Exemples |
|---|---|---|
| Commentaire | `//` jusqu'à la fin de la ligne | `// note` |
| Nom | lettre ASCII ou `_`, puis lettres, chiffres, `_` | `Summary`, `beginning`, `role_2` |
| Mot-clé | nom réservé (voir ci-dessous) | `iteration`, `field` |
| Chaîne | entre guillemets droits, sur une ligne ; échappements `\"`, `\\`, `\n` | `"Début"` |
| Entier | chiffres | `3` |
| Symboles | `{ } ( ) : , ..` | |

Mots-clés réservés : `iteration`, `sheet`, `field`, `instruction`, `develops`, `required`.

Les **noms** sont en ASCII parce qu'ils deviennent des noms de colonnes, de propriétés et de clés de traduction. Les accents vont dans les **libellés** (chaînes), qui sont ce que l'auteur voit à l'écran.

Tout s'écrit **en anglais** : mots-clés, types, arguments, noms des déclarations, des champs et des options de `choice`. Seuls les libellés et les consignes, entre guillemets, sont du texte affiché à l'auteur ; ils alimentent les traductions (`lang/fr/`). Voir [D-17](../decisions.md).

Les retours à la ligne ne comptent pas : chaque membre d'un bloc commence par un mot-clé, il n'y a donc pas besoin de point-virgule.

Les types (`text`, `line`…) ne sont **pas** des mots-clés : ce sont des noms ordinaires, reconnus par le vérificateur. Ajouter un type ne touche donc ni à l'analyseur lexical ni à l'analyseur syntaxique.

### 5.2 Grammaire (EBNF)

```ebnf
programme    = { declaration } FIN ;
declaration  = iteration | sheet ;
iteration    = "iteration" NOM [ CHAINE ] [ "develops" NOM ] bloc ;
sheet        = "sheet" NOM [ CHAINE ] bloc ;
bloc         = "{" { membre } "}" ;
membre       = instruction | field ;
instruction  = "instruction" CHAINE ;
field        = "field" NOM [ CHAINE ] ":" type { "required" } ;
type         = NOM [ "(" [ argument { "," argument } ] ")" ] ;
argument     = [ NOM ":" ] valeur [ CHAINE ] ;
valeur       = ENTIER [ ".." ENTIER ] | CHAINE | NOM ;
```

C'est une grammaire **LL(1)** : à chaque point, le prochain jeton suffit pour savoir quelle règle appliquer (sauf `argument`, qui regarde deux jetons pour distinguer `lines: 3` de `main`). L'analyseur est donc écrit à la main, en **descente récursive** : une méthode par règle.

## 6. Types de champs (v0)

| Type | Saisie à l'écran | Arguments | Exemple |
|---|---|---|---|
| `line` | champ sur une ligne | `max:` entier (caractères) | `line(max: 80)` |
| `text` | zone de texte | `lines:` entier ou intervalle (hauteur indicative) | `text(lines: 3..6)` |
| `number` | champ numérique | `min:`, `max:` entiers | `number(min: 0)` |
| `choice` | liste déroulante | au moins deux noms, sans nom d'argument, chacun suivi d'un libellé facultatif | `choice(main "Principal", secondary "Secondaire")` |

`lines: 3..6` est **indicatif** : la zone fait 3 lignes de haut et grandit jusqu'à 6. On ne bloque jamais la saisie de l'auteur.

## 7. Règles vérifiées

Le vérificateur produit des **diagnostics** : un message en français, une ligne, une colonne. Il signale toutes les erreurs d'un coup, alors que l'analyseur syntaxique s'arrête à la première (récupération sur erreur : plus tard, si le besoin se fait sentir).

Les noms ne distinguent **pas** majuscules et minuscules : `name` et `Name` sont le même champ. Ils deviennent des colonnes SQLite et des noms de fichiers, qui ne font pas la différence sous Windows.

| Code | Règle |
|---|---|
| `G000` | Erreur de syntaxe (analyse lexicale ou syntaxique) ; l'analyse s'arrête là |
| `G001` | Deux déclarations (itérations ou fiches) ne portent pas le même nom |
| `G002` | Dans une déclaration, deux champs ne portent pas le même nom |
| `G003` | Une déclaration a au plus une consigne |
| `G004` | Une itération a au moins un champ |
| `G005` | `develops X` : `X` est une itération déclarée (pas une fiche, pas elle-même) |
| `G006` | Les relations `develops` ne forment pas de cycle |
| `G007` | Le type d'un champ est connu |
| `G008` | Les arguments d'un type sont ceux qu'il accepte, avec le bon genre de valeur ; seules les options de `choice` ont un libellé |
| `G009` | Un intervalle `a..b` vérifie `1 ≤ a ≤ b` |
| `G010` | `choice` a au moins deux options, toutes différentes |
| `G011` | Les noms `id`, `created_at`, `updated_at` sont réservés pour les champs |
| `G012` | `required` n'apparaît qu'une fois par champ |

## 8. Utilisation

```sh
php artisan givre:check                       # vérifie givre/helperbook.givre
php artisan givre:check chemin/fichier.givre  # un autre fichier
php artisan givre:check --arbre               # affiche aussi l'arbre, réécrit en Givre
```

Exemple de sortie en cas d'erreur :

```
givre/helperbook.givre:13:32 · G007 · Type inconnu « textt ». Types possibles : line, text, number, choice. Vouliez-vous dire « text » ?
 13 |     field beginning "Début"  : textt(lines: 3..6)
    |                                ^
```

Organisation du code :

| Fichier | Rôle |
|---|---|
| `src/Givre/Lexer.php` | analyse lexicale |
| `src/Givre/Parser.php` | analyse syntaxique, une méthode par règle de la grammaire |
| `src/Givre/Ast/` | nœuds de l'arbre syntaxique (classes immuables) |
| `src/Givre/Checker.php` | règles G001 à G012 ; la table `TYPES` liste les types et leurs arguments |
| `src/Givre/Analyzer.php` | enchaîne les trois étapes, transforme toute erreur en diagnostic |
| `src/Givre/TreePrinter.php` | réécrit l'arbre en Givre normalisé |
| `app/Console/Commands/GivreCheckCommand.php` | la commande artisan |
| `tests/Unit/Givre/` | un test par erreur possible, avec sa position |

Ajouter un type de champ = ajouter une ligne dans `Checker::TYPES` (et, plus tard, sa génération).

## 9. Cible de compilation (proposition, à confirmer en G-03)

| Déclaration Givre | Code généré |
|---|---|
| `iteration` | une ligne de `snowflake_steps`, identifiée par le nom de l'itération, dont `content` (JSON) a une clé par champ ; un écran Livewire ; l'ordre des itérations dans le fichier donne l'ordre et le numéro **affichés**, jamais stockés |
| `develops` | ~~la constante `SnowflakeService::DEPENDS_ON`~~ les liens du registre généré `App\Generated\Iterations`, lu par `SnowflakeService` ([D-19](../decisions.md)) |
| `sheet` | une table, une classe de base `Generated\Models\<Nom>Base` dont hérite le modèle écrit à la main ([D-19](../decisions.md)), un écran de liste et un écran de fiche |
| libellés, consignes | `lang/fr/givre.php` |
| `required` | règle de validation Laravel, affichée sans bloquer l'autosauvegarde |

Ce découpage respecte [D-02](../decisions.md) : chaque information vit à un seul endroit.

**Questions** :

1. ~~Les tables générées s'appellent-elles d'après le nom Givre (`personnages`) ou faut-il un nom anglais (`characters`) ?~~ **Tranché, [D-15](../decisions.md) puis [D-17](../decisions.md)** : nom anglais. La fiche porte elle-même un nom anglais (`Character`), la table s'en déduit (`characters`), sans option `table`. Les champs donnent les noms de colonnes (`name`, `goal`…).
2. ~~Comment évolue un fichier `.flocon` existant quand on ajoute un champ dans un fichier `.givre` ?~~ **Tranché, [D-16](../decisions.md)** : migrations incrémentales, calculées par comparaison avec `givre/helperbook.lock.json` ; en v0, renommage, suppression et changement de type sont refusés.
3. ~~La clé d'une itération en base : son rang dans le fichier ou son nom ?~~ **Tranché, [D-18](../decisions.md)** : son nom Givre (`snowflake_steps.iteration = "Summary"`). Insérer, supprimer ou réordonner ne touche pas aux données ; renommer une itération est refusé, comme pour un champ.

## 10. Feuille de route

Les tickets sont dans [lot G](../lots/lot-g-langage.md). Grandes étapes :

1. **v0, G-01** : conception, analyseur lexical, analyseur syntaxique, vérificateur, commande `givre:check`.
2. **G-02** : coloration syntaxique dans VS Code.
3. **G-03 à G-05** : générateur (migrations et modèles, puis écrans, puis traductions).
4. **v1** : ce que demanderont les itérations suivantes (liens entre fiches, par exemple « un personnage habite un lieu », les scènes…).
