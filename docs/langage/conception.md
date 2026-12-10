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
- Noms de classes en anglais (convention du dépôt), **mots-clés et messages d'erreur en français** : le langage s'adresse à l'auteur du logiciel, qui pense son domaine en français.

## 3. Ce que le langage doit décrire en v0

Les écrans demandés pour les premières itérations :

| Itération | Écran | Contenu |
|---|---|---|
| 1 | Résumé | L'histoire en quelques lignes |
| 2 | Structure | Trois blocs de quelques lignes : début, milieu, fin. Développe l'itération 1 |
| — | Fiche personnage | Nom, rôle, objectif, conflit, description |
| — | Fiche lieu | Nom, description, ambiance |

On va ensuite « de plus en plus dans le détail » : chaque nouvelle itération en **développe** une précédente. Cette relation est donc une construction du langage (`developpe`) dès la v0. Elle servira à la vue en cascade et au signalement « à revoir » du [lot 1.1](../lots/lot-1-1-flocon.md).

Le découpage en trois blocs remplace, pour l'itération 2, les cinq phrases de la méthode d'origine (voir [D-14](../decisions.md)).

## 4. Exemple complet

Le fichier [givre/helperbook.givre](../../givre/helperbook.givre) décrit les écrans de la v0 :

```givre
// L'histoire en quelques lignes.
iteration Resume "Résumé de l'histoire" {
    consigne "Racontez votre histoire en quelques lignes : qui, que veut-il, qu'est-ce qui l'en empêche."
    champ resume "Résumé" : texte(lignes: 3..6) requis
}

// Le résumé développé en trois blocs.
iteration Structure "Début, milieu, fin" developpe Resume {
    consigne "Développez votre résumé en trois blocs de quelques lignes."
    champ debut  "Début"  : texte(lignes: 3..6)
    champ milieu "Milieu" : texte(lignes: 3..6)
    champ fin    "Fin"    : texte(lignes: 3..6)
}

fiche Personnage "Personnage" {
    champ nom         "Nom"         : ligne requis
    champ role        "Rôle"        : choix(principal, secondaire, figurant)
    champ objectif    "Objectif"    : texte(lignes: 2..4)
    champ conflit     "Conflit"     : texte(lignes: 2..4)
    champ description "Description" : texte
}

fiche Lieu "Lieu" {
    champ nom         "Nom"         : ligne requis
    champ description "Description" : texte
    champ ambiance    "Ambiance"    : texte(lignes: 2..4)
}
```

## 5. Syntaxe

### 5.1 Lexique

| Élément | Règle | Exemples |
|---|---|---|
| Commentaire | `//` jusqu'à la fin de la ligne | `// note` |
| Nom | lettre ASCII ou `_`, puis lettres, chiffres, `_` | `Resume`, `debut`, `role_2` |
| Mot-clé | nom réservé (voir ci-dessous) | `iteration`, `champ` |
| Chaîne | entre guillemets droits, sur une ligne ; échappements `\"`, `\\`, `\n` | `"Début"` |
| Entier | chiffres | `3` |
| Symboles | `{ } ( ) : , ..` | |

Mots-clés réservés : `iteration`, `fiche`, `champ`, `consigne`, `developpe`, `requis`.

Les **noms** sont en ASCII parce qu'ils deviennent des noms de colonnes, de propriétés et de clés de traduction. Les accents vont dans les **libellés** (chaînes), qui sont ce que l'auteur voit à l'écran.

Les retours à la ligne ne comptent pas : chaque membre d'un bloc commence par un mot-clé, il n'y a donc pas besoin de point-virgule.

Les types (`texte`, `ligne`…) ne sont **pas** des mots-clés : ce sont des noms ordinaires, reconnus par le vérificateur. Ajouter un type ne touche donc ni à l'analyseur lexical ni à l'analyseur syntaxique.

### 5.2 Grammaire (EBNF)

```ebnf
programme    = { declaration } FIN ;
declaration  = iteration | fiche ;
iteration    = "iteration" NOM [ CHAINE ] [ "developpe" NOM ] bloc ;
fiche        = "fiche" NOM [ CHAINE ] bloc ;
bloc         = "{" { membre } "}" ;
membre       = consigne | champ ;
consigne     = "consigne" CHAINE ;
champ        = "champ" NOM [ CHAINE ] ":" type { "requis" } ;
type         = NOM [ "(" [ argument { "," argument } ] ")" ] ;
argument     = [ NOM ":" ] valeur ;
valeur       = ENTIER [ ".." ENTIER ] | CHAINE | NOM ;
```

C'est une grammaire **LL(1)** : à chaque point, le prochain jeton suffit pour savoir quelle règle appliquer (sauf `argument`, qui regarde deux jetons pour distinguer `lignes: 3` de `principal`). L'analyseur est donc écrit à la main, en **descente récursive** : une méthode par règle.

## 6. Types de champs (v0)

| Type | Saisie à l'écran | Arguments | Exemple |
|---|---|---|---|
| `ligne` | champ sur une ligne | `max:` entier (caractères) | `ligne(max: 80)` |
| `texte` | zone de texte | `lignes:` entier ou intervalle (hauteur indicative) | `texte(lignes: 3..6)` |
| `nombre` | champ numérique | `min:`, `max:` entiers | `nombre(min: 0)` |
| `choix` | liste déroulante | au moins deux noms, sans nom d'argument | `choix(principal, secondaire)` |

`lignes: 3..6` est **indicatif** : la zone fait 3 lignes de haut et grandit jusqu'à 6. On ne bloque jamais la saisie de l'auteur.

## 7. Règles vérifiées

Le vérificateur produit des **diagnostics** : un message en français, une ligne, une colonne. Il signale toutes les erreurs d'un coup, alors que l'analyseur syntaxique s'arrête à la première (récupération sur erreur : plus tard, si le besoin se fait sentir).

Les noms ne distinguent **pas** majuscules et minuscules : `nom` et `Nom` sont le même champ. Ils deviennent des colonnes SQLite et des noms de fichiers, qui ne font pas la différence sous Windows.

| Code | Règle |
|---|---|
| `G000` | Erreur de syntaxe (analyse lexicale ou syntaxique) ; l'analyse s'arrête là |
| `G001` | Deux déclarations (itérations ou fiches) ne portent pas le même nom |
| `G002` | Dans une déclaration, deux champs ne portent pas le même nom |
| `G003` | Une déclaration a au plus une consigne |
| `G004` | Une itération a au moins un champ |
| `G005` | `developpe X` : `X` est une itération déclarée (pas une fiche, pas elle-même) |
| `G006` | Les relations `developpe` ne forment pas de cycle |
| `G007` | Le type d'un champ est connu |
| `G008` | Les arguments d'un type sont ceux qu'il accepte, avec le bon genre de valeur |
| `G009` | Un intervalle `a..b` vérifie `1 ≤ a ≤ b` |
| `G010` | `choix` a au moins deux options, toutes différentes |
| `G011` | Les noms `id`, `created_at`, `updated_at` sont réservés pour les champs |
| `G012` | `requis` n'apparaît qu'une fois par champ |

## 8. Utilisation

```sh
php artisan givre:check                       # vérifie givre/helperbook.givre
php artisan givre:check chemin/fichier.givre  # un autre fichier
php artisan givre:check --arbre               # affiche aussi l'arbre, réécrit en Givre
```

Exemple de sortie en cas d'erreur :

```
givre/helperbook.givre:13:29 · G007 · Type inconnu « textee ». Types possibles : ligne, texte, nombre, choix. Vouliez-vous dire « texte » ?
 13 |     champ debut  "Début"  : textee(lignes: 3..6)
    |                             ^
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
| `iteration` | une ligne de `snowflake_steps` dont `content` (JSON) a une clé par champ ; un écran Livewire ; l'ordre des itérations dans le fichier donne leur numéro |
| `developpe` | la constante `SnowflakeService::DEPENDS_ON` |
| `fiche` | une table, un modèle Eloquent, un écran de liste et un écran de fiche |
| libellés, consignes | `lang/fr/givre.php` |
| `requis` | règle de validation Laravel, affichée sans bloquer l'autosauvegarde |

Ce découpage respecte [D-02](../decisions.md) : chaque information vit à un seul endroit.

**Questions ouvertes** :

1. Les tables générées s'appellent-elles d'après le nom Givre (`personnages`) ou faut-il un nom anglais (`characters`) pour suivre les conventions du dépôt ? Proposition : une option `table "characters"` dans la fiche, ajoutée quand le générateur en aura besoin.
2. Comment évolue un fichier `.flocon` existant quand on ajoute un champ dans un fichier `.givre` ? Le générateur devra produire des **migrations incrémentales**, jamais modifier une migration livrée.

## 10. Feuille de route

Les tickets sont dans [lot G](../lots/lot-g-langage.md). Grandes étapes :

1. **v0, G-01** : conception, analyseur lexical, analyseur syntaxique, vérificateur, commande `givre:check`.
2. **G-02** : coloration syntaxique dans VS Code.
3. **G-03 à G-05** : générateur (migrations et modèles, puis écrans, puis traductions).
4. **v1** : ce que demanderont les itérations suivantes (liens entre fiches, par exemple « un personnage habite un lieu », les scènes…).
