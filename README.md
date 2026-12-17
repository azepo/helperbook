# HelperBook

**Un logiciel de bureau pour concevoir un roman, de l'idée en une phrase jusqu'au manuscrit découpé en chapitres.**

HelperBook s'appuie sur la **méthode Flocon** (*Snowflake*) : on part d'un résumé de quelques lignes, puis chaque itération développe la précédente, de plus en plus en détail. Autour de la méthode : fiches personnages et lieux, interviews de personnages, notes épinglées, scènes et chapitrage.

- **Local d'abord** : un fichier `.flocon` par roman, aucun compte, aucun cloud.
- **Guidant, pas enfermant** : on suit le Flocon pas à pas ou on navigue librement.
- **Zéro perte** : sauvegarde continue et copies de secours.

Il est construit avec **Laravel + Livewire**, livré comme une application de bureau par **NativePHP**, et décrit en grande partie dans **Givre**, un langage créé pour lui.

> **Statut : en construction, rien d'utilisable pour un auteur pour l'instant.** Voir [État d'avancement](#état-davancement).

---

## ❄️ Givre, le langage de HelperBook

Givre est un **petit langage dédié** qui décrit les données et les écrans de saisie de HelperBook. Il est **compilé vers du Laravel ordinaire**, comme TypeScript est compilé vers JavaScript : migrations, modèles, composants Livewire, textes d'interface.

Le nom vient de la méthode Flocon : le givre, c'est l'eau qui cristallise peu à peu en flocon, comme une histoire qui se précise d'itération en itération.

### À quoi ça ressemble

Extrait de [givre/helperbook.givre](givre/helperbook.givre) :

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
```

- `iteration` : une étape du Flocon, avec sa consigne et ses champs. `develops` dit quelle itération elle détaille.
- `sheet` : une fiche (personnage, lieu…), qui deviendra une table, un modèle et un écran.
- Types de champs : `line`, `text`, `number`, `choice`.
- Tout est en anglais (mots-clés, noms, colonnes) ; seuls les **libellés entre guillemets** sont en français et iront dans `lang/fr/`.

### Comment ça marche

```mermaid
flowchart LR
    S["givre/helperbook.givre"] --> L["Lexer"]
    L -->|jetons| P["Parser"]
    P -->|arbre syntaxique| C["Checker<br/>règles G001 à G012"]
    C -->|arbre validé| G["Générateur<br/>(à venir : G-03 à G-05)"]
    G --> O["Code Laravel committé<br/>migrations, modèles, Livewire, lang/fr"]
    O --> N["Application NativePHP"]
```

- Le compilateur est **écrit à la main en PHP**, dans [src/Givre/](src/Givre/) (espace de noms `Givre\`), **sans dépendance à Laravel**. L'analyseur syntaxique est en descente récursive, une méthode par règle de grammaire.
- Givre ne sert **qu'au développement** : le code généré est relu et versionné, et l'application installée n'exécute jamais Givre.
- **Code généré et code écrit à la main ne partagent aucun fichier** : le générateur écrit dans `app/Generated/` (par exemple `CharacterBase`), le comportement va dans les classes écrites à la main qui en héritent (`Character extends CharacterBase`).
- **Règle de croissance** : une construction n'entre dans le langage que si un écran de HelperBook l'utilise. Givre grandit avec le logiciel, il ne se conçoit pas d'avance.

### L'essayer

```bash
php artisan givre:check                         # vérifie givre/helperbook.givre
php artisan givre:check chemin/fichier.givre    # un autre fichier
php artisan givre:check --arbre                 # affiche aussi l'arbre, réécrit en Givre
```

Les erreurs sont signalées en français, avec position, code et repère :

```
givre/helperbook.givre:13:32 · G007 · Type inconnu « textt ». Types possibles : line, text, number, choice. Vouliez-vous dire « text » ?
 13 |     field beginning "Début"  : textt(lines: 3..6)
    |                                ^
```

Coloration syntaxique dans VS Code : extension locale dans [tools/vscode-givre/](tools/vscode-givre/README.md). Sous Windows, depuis PowerShell à la racine du dépôt :

```powershell
powershell -ExecutionPolicy Bypass -File tools\vscode-givre\install.ps1
```

**Pour aller plus loin** : [conception du langage](docs/langage/conception.md) (syntaxe, grammaire EBNF, règles vérifiées, cible de compilation) et [lot G](docs/lots/lot-g-langage.md).

---

## 🖥️ NativePHP : une application de bureau en Laravel

[NativePHP Desktop](https://nativephp.com) (v2, paquet `nativephp/desktop`) livre une application **Laravel classique** comme un programme installable :

- une fenêtre **Electron** (Chromium) affiche les pages servies par un **PHP embarqué** : l'utilisateur n'a rien à installer ;
- on écrit du **Laravel normal** : routes, Livewire, Eloquent, migrations ;
- les fonctions natives (fenêtres, menus, raccourcis, dialogues) s'appellent depuis PHP par des facades, isolées dans `app/Native/` pour pouvoir être remplacées par des doublures dans les tests ;
- deux bases SQLite : celle de l'application (réglages, romans récents) et celle du **roman ouvert**, le fichier `.flocon`, branchée à chaud.

Détails : [architecture](docs/architecture.md).

---

## État d'avancement

*Mis à jour le 17/12/2026.*

Le projet avance sur **deux chantiers qui convergent** avant les fonctionnalités : le **socle** de l'application (lot 0) et le **langage Givre** (lot G).

| Chantier | Fait | Prochaine étape |
|---|---|---|
| **Lot G — Givre** | ✅ G-01 conception, lexer, parser, vérificateur, `givre:check`<br>✅ G-02 coloration VS Code | G-03 générateur de données (attend L0-04) |
| **Lot 0 — Socle** | ✅ L0-01 NativePHP validé sous WSL, build Windows testé | L0-02 outillage front et qualité (faisable maintenant) |
| Lots 1 à 5 — Fonctionnalités | ⏸️ pas commencés | — |

Jalons à venir :

| Jalon | Critère |
|---|---|
| **M0 — Ça tourne** | Créer un roman, fermer l'app, rouvrir : tout est là. |
| **MG — HelperBook décrit en Givre** | Les écrans « Résumé », « Début, milieu, fin », « Personnage » et « Lieu », générés depuis `helperbook.givre`, s'ouvrent dans la fenêtre NativePHP et enregistrent la saisie. |
| **M1 — Squelette d'histoire** | Pitch, structure, personnages principaux saisis. |
| **M2 — Concevoir le roman** | De la phrase-pitch à la liste de chapitres, sans quitter l'app. Installateur Windows. |

L'état exact est calculé à partir des fichiers de lots :

```bash
php artisan plan:status            # avancement, tickets faisables, décisions à trancher
php artisan plan:status G          # détail d'un lot
php artisan plan:status L0-04      # détail d'un ticket
php artisan plan:status --mermaid  # graphe des dépendances (voir docs/suivi.md)
```

Le graphe des dépendances est dans [docs/suivi.md](docs/suivi.md) ; l'état de chaque ticket y est écrit en toutes lettres (« FAIT », « FAISABLE », « BLOQUÉ »).

---

## S'y retrouver

### Par où commencer

| Je veux… | Lire |
|---|---|
| Comprendre le projet et le plan | [plan.md](plan.md) |
| Découvrir Givre | [docs/langage/conception.md](docs/langage/conception.md) |
| Comprendre l'architecture et NativePHP | [docs/architecture.md](docs/architecture.md) |
| Installer et lancer le projet | [docs/dev-setup.md](docs/dev-setup.md) |
| Savoir pourquoi tel choix a été fait | [docs/decisions.md](docs/decisions.md) |
| Voir comment on travaille (tickets, boucle avec Claude Code) | [docs/methode.md](docs/methode.md) |
| Trouver le prochain ticket | [docs/lots/](docs/lots/), `php artisan plan:status` |

### Arborescence

```
givre/helperbook.givre    la description de HelperBook en Givre
src/Givre/                le compilateur Givre (PHP pur, sans Laravel)
app/                      l'application Laravel (commandes givre:check, plan:status…)
app/Generated/            ⚠ code généré par Givre, à venir, ne pas modifier à la main
tests/Unit/Givre/         tests du compilateur, une entrée par erreur possible
tools/vscode-givre/       coloration syntaxique pour VS Code
docs/                     plan détaillé, architecture, décisions, lots, comptes rendus
plan.md                   porte d'entrée du plan
```

---

## Démarrage rapide

Développement sous **WSL2** (Ubuntu) avec PHP 8.5, Composer, Node 22. Procédure complète et pièges connus : [docs/dev-setup.md](docs/dev-setup.md).

```bash
sudo apt install php8.5-sqlite3        # obligatoire, voir dev-setup.md
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan native:install --no-interaction
(cd vendor/nativephp/desktop/resources/electron/node_modules/electron && node install.js)
php artisan native:migrate

composer native:dev                    # lance Vite + la fenêtre Electron
php artisan test                       # tests
php artisan givre:check                # vérifie le fichier Givre
```

## Stack

| Brique | Version |
|---|---|
| PHP | 8.5 |
| Laravel | 13 |
| NativePHP Desktop | 2.5 (Electron 45) |
| Livewire, Alpine.js, Tailwind CSS 4 | interface |
| SQLite | un fichier par roman |
| PHPUnit | tests |

## Conventions

- Un ticket = une branche (`feat/L0-03-autosave`), commits préfixés par l'identifiant (`L0-03 autosave avec debounce`).
- Code en anglais, textes d'interface en français dans `lang/fr/`.
- Formatage : `vendor/bin/pint`.

## Licence

[MIT](LICENSE).
