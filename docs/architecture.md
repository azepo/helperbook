# Architecture

## 1. NativePHP expliqué à un développeur PHP

NativePHP permet de livrer une application **Laravel classique** comme une application de bureau.

```
┌──────────────── Application installée (HelperBook.exe) ────────────────┐
│                                                                        │
│  Electron (Chromium + Node)            Binaire PHP embarqué            │
│  ┌──────────────────────┐   HTTP     ┌──────────────────────────────┐  │
│  │ Fenêtre = un onglet  │ ─────────▶ │ Serveur PHP local            │  │
│  │ Chromium qui affiche │ ◀───────── │ → ton application Laravel    │  │
│  │ http://127.0.0.1:xxx │   HTML     │   (routes, Livewire, Eloquent)│  │
│  └──────────────────────┘            └──────────────┬───────────────┘  │
│            ▲   API native (fenêtres, menus,         │                  │
│            └── raccourcis, dialogues) ◀─────────────┘ Facades PHP      │
│                                                                        │
│  Données : dossier « AppData » de l'utilisateur (SQLite, fichiers)     │
└────────────────────────────────────────────────────────────────────────┘
```

Ce qu'il faut retenir :

- **Tu écris du Laravel normal.** Routes, contrôleurs, Livewire, Eloquent, migrations : rien ne change.
- **L'interface est du HTML** affiché par Chromium. Livewire et Alpine fonctionnent comme dans un navigateur.
- **Les fonctions natives** s'appellent depuis PHP via des facades : `Window::open()`, `Menu::create()`, `GlobalShortcut::key()->event()`, `Dialog::new()->open()`, `Notification::new()->show()`.
- **Les événements natifs** (clic sur un menu, raccourci pressé) arrivent dans Laravel comme des **événements** que l'on écoute avec un listener ou dans un composant Livewire (`#[On('native:...')]`).
- **Le point d'entrée natif** est `app/Providers/NativeAppServiceProvider.php` : sa méthode `boot()` ouvre la fenêtre principale, déclare menus et raccourcis.
- **PHP est embarqué** : l'utilisateur n'a rien à installer.

Commandes utiles (vérifiées en L0-01 avec `nativephp/desktop` 2.5 ; pièges dans [dev-setup.md](dev-setup.md)) :

| Commande | Rôle |
|---|---|
| `composer require nativephp/desktop` | Installer le paquet (v2 ; `nativephp/electron` est l'ancien paquet v1) |
| `php artisan native:install` | Publier `config/nativephp.php`, installer Electron |
| `composer native:dev` / `php artisan native:run` | Lancer l'app en développement |
| `php artisan native:migrate` | Migrer la base de l'application native |
| `php artisan native:build win` | Construire l'installateur Windows |

Documentation : <https://nativephp.com/docs/desktop/2/getting-started/installation>

## 2. Givre : du fichier `.givre` au code Laravel

Givre ([D-13](decisions.md), [conception](langage/conception.md)) décrit les **données et les écrans de saisie** de HelperBook. Il sert **au développement seulement** : le compilateur produit du Laravel ordinaire, committé et relu, que NativePHP livre comme le reste. L'application installée n'exécute jamais Givre.

```
  DÉVELOPPEMENT                                        EXÉCUTION (NativePHP)
  ─────────────                                        ─────────────────────
  givre/helperbook.givre                               Electron ─HTTP─▶ Laravel
        │                                                                │
        ▼                                                                ▼
  src/Givre/  Lexer → Parser → Checker → Générateur    Livewire écrits à la main
        │                       (G-03 … G-05)            et générés ─▶ Actions ─▶ Modèles
        │                                                                │
        ├─▶ givre/helperbook.lock.json (état du dernier build)           ▼
        │                                                          fichier .flocon
        └─▶ code généré, committé ──────────────────────────────▶  (migrations
            app/Generated/, resources/views/generated/,              appliquées à
            database/migrations/project/*_givre_*.php,               l'ouverture)
            lang/fr/givre.php
```

| Commande | Rôle |
|---|---|
| `php artisan givre:check [fichier] [--arbre]` | Vérifier un fichier `.givre` (G-01) |
| `php artisan givre:build` | Générer le code et mettre à jour le fichier de verrou (G-03) |

### 2.1 Frontière entre code généré et code écrit à la main ([D-19](decisions.md))

Règle : **un fichier généré n'est jamais modifié à la main, un fichier écrit à la main n'est jamais réécrit par le générateur.**

| Ce qui est généré | Où | Réécrit à chaque build ? |
|---|---|---|
| Classe de base d'un modèle de fiche (`CharacterBase` : table, `$fillable`, casts, enums de `choice`) | `app/Generated/Models/` | oui |
| Registre des itérations (ordre, libellés, champs, liens `develops`) | `app/Generated/Iterations.php` | oui |
| Composants d'écran (formulaire d'itération, fiche) | `app/Generated/Livewire/`, `resources/views/generated/` | oui |
| Textes d'interface | `lang/fr/givre.php` | oui |
| Migrations des fiches | `database/migrations/project/<date>_givre_<n>.php` | **non** : créées une fois, jamais modifiées ([D-16](decisions.md)) |
| Modèle final `Character extends Generated\Models\CharacterBase` | `app/Models/Project/` | **non** : créé vide au premier build s'il n'existe pas, puis écrit à la main |

Conséquences :

- **Le comportement va dans la classe écrite à la main** : relations, observers d'indexation, accesseurs, portrait… Ajouter un champ dans le `.givre` régénère `CharacterBase` sans toucher à `Character`.
- **Le code écrit à la main lit le registre, il n'est pas modifié par le générateur.** `SnowflakeService` lit l'ordre et les liens `develops` dans `App\Generated\Iterations` ; l'assistant et sa frise affichent les itérations du registre, sans supposer un nombre d'étapes.
- **Un écran généré peut être utilisé tel quel** (l'assistant affiche le formulaire de l'itération) **ou être inclus dans un écran écrit à la main** (la fiche personnage, avec ses onglets Relations et Interviews, inclut le formulaire généré).
- Tout fichier généré commence par un en-tête « Fichier généré par Givre depuis `givre/helperbook.givre`, ne pas modifier ».

### 2.2 Ce que Givre ne fait pas

Il ne décrit que **la forme des données et les formulaires de saisie**. Restent écrits à la main : l'assistant et sa frise, la vue en cascade, le signalement « à revoir », le compteur de mots, les relations entre fiches, l'arborescence des lieux, la recherche, l'éditeur. Quand un écran a besoin d'une construction nouvelle (lien entre fiches, itération qui porte sur des fiches…), un ticket G-06, G-07… étend le langage (règle de croissance, [plan § 3](../plan.md)).

### 2.3 Le compilateur dans l'application livrée

`src/Givre/` et la commande `givre:*` ne servent pas à l'exécution. Ils sont exclus du build NativePHP (`cleanup_exclude_files` dans `config/nativephp.php`, à faire en L1.7-06).

## 3. Deux bases de données

| Connexion | Fichier | Contenu | Durée de vie |
|---|---|---|---|
| `nativephp` (app) | `AppData/HelperBook/database.sqlite` | Réglages, romans récents, modèles d'interview personnalisés globaux | Toujours ouverte |
| `project` | `MonRoman.flocon` (choisi par l'auteur) | Tout le contenu du roman | Ouverte tant que le roman est ouvert |

Le `ProjectManager` reconfigure la connexion `project` à l'ouverture d'un roman (`config(['database.connections.project.database' => $path])` puis `DB::purge('project')`), et applique les migrations du dossier `database/migrations/project/`, écrites à la main ou générées par Givre.

**Version d'un fichier `.flocon`** ([D-20](decisions.md)) : la table `migrations` du fichier dit quelles migrations il a reçues. Si elle en contient une que l'application ne connaît pas, le fichier vient d'une version plus récente : on refuse de l'ouvrir.

Tous les modèles du roman héritent de `App\Models\Project\ProjectModel`, qui fixe `$connection = 'project'` ; les classes de base générées en héritent aussi.

## 4. Couches

```
Livewire (UI)          → affiche, valide la saisie, appelle une Action
   │                     (écrits à la main, ou générés par Givre dans app/Generated/Livewire)
Actions                → un cas d'usage = une classe (SaveIterationContent, MoveSceneToChapter…)
   │
Services               → logique transverse (ProjectManager, SnowflakeService, ChapteringService, SearchIndexer)
   │                     lisent le registre généré App\Generated\Iterations
Models (Eloquent)      → données, relations, casts
   │                     Character (main) extends Generated\Models\CharacterBase (généré)
Native (interfaces)    → WindowGateway, DialogGateway, NotifierGateway → implémentations NativePHP ou fakes de test
```

Règles :

- Un composant Livewire **ne contient pas de règle métier** ; il appelle une Action. Les composants générés aussi : ils appellent des Actions génériques écrites à la main (enregistrer le contenu d'une itération, enregistrer un champ de fiche).
- Les Actions sont testables sans interface (tests Pest « Feature » sur l'Action).
- Aucune facade NativePHP en dehors de `app/Native/` et de `NativeAppServiceProvider`.
- Le générateur ne produit aucun appel natif.

## 5. Arborescence

```
givre/
  helperbook.givre       description de HelperBook (écrit à la main)
  helperbook.lock.json   état du dernier build (généré, committé)
src/Givre/               compilateur : Lexer, Parser, Ast/, Checker, Analyzer, (générateur)
app/
  Actions/
    Snowflake/  Characters/  Interviews/  Locations/  Notes/  Structure/
  Console/Commands/      GivreCheckCommand, GivreBuildCommand
  Generated/             ⚠ généré par Givre, ne pas modifier
    Iterations.php       registre des itérations
    Models/              CharacterBase, LocationBase…
    Livewire/            formulaires d'itération et de fiche
  Livewire/
    Home/            Welcome (romans récents, nouveau, ouvrir)
    Layout/          Sidebar, ContextPanel, SaveIndicator, CommandPalette
    Snowflake/       Wizard, StepTimeline, CascadeView (affichent les formulaires générés)
    Characters/      Index, Sheet, Relations
    Interviews/      Session, TemplateEditor, QuestionBank
    Locations/       Tree, Sheet, Gallery
    Notes/           Board, QuickCapture, PinnedPanel, NoteCard
    Structure/       ChapterBoard, SceneList, SceneSheet
  Models/
    App/             Setting, RecentProject
    Project/         ProjectModel (base), ProjectMeta, SnowflakeStep,
                     Character, Location (étendent les bases générées),
                     CharacterRelation, InterviewTemplate, InterviewQuestion,
                     Interview, InterviewAnswer, Media, Scene,
                     Chapter, Note, Tag
  Native/
    Contracts/       WindowGateway, DialogGateway, NotifierGateway
    NativePhp/       implémentations réelles
  Services/
    ProjectManager       création / ouverture / bascule de base / migrations
    BackupService        copies de secours (VACUUM INTO), rotation
    SnowflakeService     propagation entre itérations, signalement « à revoir »
    ChapteringService    suggestions de découpage
    SearchIndexer        alimentation de l'index FTS5
    WordCounter          comptage de mots partagé
  Providers/
    NativeAppServiceProvider.php
database/
  migrations/          base de l'application
  migrations/project/  base d'un roman (écrites à la main et *_givre_* générées)
  seeders/             InterviewTemplatesSeeder
lang/fr/               textes écrits à la main ; givre.php généré
resources/views/
  livewire/…           vues écrites à la main
  generated/…          ⚠ vues générées par Givre
tests/
  Unit/  Unit/Givre/  Feature/  Browser/
  Fakes/               FakeWindowGateway, FakeDialogGateway…
tools/vscode-givre/    coloration syntaxique (G-02)
```

## 6. Front

- **Livewire 4** ([D-12](decisions.md)) + **Alpine.js** + **Tailwind CSS**.
- **TipTap** encapsulé dans un composant Alpine `x-rich-text`, synchronisé avec Livewire par `wire:model` (avec debounce). Format stocké : voir [décision D-06](decisions.md). Les champs Givre `text` sont du texte brut en v0 ([D-21](decisions.md)).
- **SortableJS** pour le glisser-déposer (tableau de liège, chapitrage). Le nouvel ordre est envoyé à une Action en une seule requête.
- Tous les assets sont compilés par Vite et **embarqués** : aucun CDN (l'app est hors ligne).

## 7. Conventions

- PHP 8.3+, `declare(strict_types=1);`, formatage `pint` (le code généré aussi : `givre:build` le passe dans `pint`).
- Noms de code en anglais, textes d'interface en français dans `lang/fr/`. Givre est en anglais lui aussi, seuls ses libellés sont en français ([D-17](decisions.md)).
- Une migration par table ; jamais de modification d'une migration déjà livrée (les fichiers `.flocon` des utilisateurs existent). Cela vaut pour les migrations générées ([D-16](decisions.md)).
- Rien n'est modifié à la main dans `app/Generated/`, `resources/views/generated/` ni `lang/fr/givre.php` ([D-19](decisions.md)).
- Toute écriture passe par une Action qui déclenche la mise à jour de l'index de recherche (observer Eloquent).
