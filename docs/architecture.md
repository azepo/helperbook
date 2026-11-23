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

## 2. Deux bases de données

| Connexion | Fichier | Contenu | Durée de vie |
|---|---|---|---|
| `nativephp` (app) | `AppData/HelperBook/database.sqlite` | Réglages, romans récents, modèles d'interview personnalisés globaux | Toujours ouverte |
| `project` | `MonRoman.flocon` (choisi par l'auteur) | Tout le contenu du roman | Ouverte tant que le roman est ouvert |

Le `ProjectManager` reconfigure la connexion `project` à l'ouverture d'un roman (`config(['database.connections.project.database' => $path])` puis `DB::purge('project')`), et applique les migrations du dossier `database/migrations/project/`.

Tous les modèles du roman héritent de `App\Models\Project\ProjectModel`, qui fixe `$connection = 'project'`.

## 3. Couches

```
Livewire (UI)          → affiche, valide la saisie, appelle une Action
   │
Actions                → un cas d'usage = une classe (CreateCharacterFromStep3, MoveSceneToChapter…)
   │
Services               → logique transverse (ProjectManager, SnowflakeService, ChapteringService, SearchIndexer)
   │
Models (Eloquent)      → données, relations, casts
   │
Native (interfaces)    → WindowGateway, DialogGateway, NotifierGateway → implémentations NativePHP ou fakes de test
```

Règles :

- Un composant Livewire **ne contient pas de règle métier** ; il appelle une Action.
- Les Actions sont testables sans interface (tests Pest « Feature » sur l'Action).
- Aucune facade NativePHP en dehors de `app/Native/` et de `NativeAppServiceProvider`.

## 4. Arborescence

```
app/
  Actions/
    Snowflake/  Characters/  Interviews/  Locations/  Notes/  Structure/
  Livewire/
    Home/            Welcome (romans récents, nouveau, ouvrir)
    Layout/          Sidebar, ContextPanel, SaveIndicator, CommandPalette
    Snowflake/       Wizard, StepTimeline, Step1 … Step10, CascadeView
    Characters/      Index, Sheet, Relations
    Interviews/      Session, TemplateEditor, QuestionBank
    Locations/       Tree, Sheet, Gallery
    Notes/           Board, QuickCapture, PinnedPanel, NoteCard
    Structure/       ChapterBoard, SceneList, SceneSheet
  Models/
    App/             Setting, RecentProject
    Project/         ProjectModel (base), ProjectMeta, SnowflakeStep, Character,
                     CharacterRelation, InterviewTemplate, InterviewQuestion,
                     Interview, InterviewAnswer, Location, Media, Scene,
                     Chapter, Note, Tag
  Native/
    Contracts/       WindowGateway, DialogGateway, NotifierGateway
    NativePhp/       implémentations réelles
  Services/
    ProjectManager       création / ouverture / bascule de base / migrations
    BackupService        copies de secours (VACUUM INTO), rotation
    SnowflakeService     propagation entre étapes, signalement « à revoir »
    ChapteringService    suggestions de découpage
    SearchIndexer        alimentation de l'index FTS5
    WordCounter          comptage de mots partagé
  Providers/
    NativeAppServiceProvider.php
database/
  migrations/          base de l'application
  migrations/project/  base d'un roman
  seeders/             InterviewTemplatesSeeder
lang/fr/
resources/views/livewire/…
tests/
  Unit/  Feature/  Browser/
  Fakes/               FakeWindowGateway, FakeDialogGateway…
```

## 5. Front

- **Livewire 4** ([D-12](decisions.md)) + **Alpine.js** + **Tailwind CSS**.
- **TipTap** encapsulé dans un composant Alpine `x-rich-text`, synchronisé avec Livewire par `wire:model` (avec debounce). Format stocké : voir [décision D-06](decisions.md).
- **SortableJS** pour le glisser-déposer (tableau de liège, chapitrage). Le nouvel ordre est envoyé à une Action en une seule requête.
- Tous les assets sont compilés par Vite et **embarqués** : aucun CDN (l'app est hors ligne).

## 6. Conventions

- PHP 8.3+, `declare(strict_types=1);`, formatage `pint`.
- Noms de code en anglais, textes d'interface en français dans `lang/fr/`.
- Une migration par table ; jamais de modification d'une migration déjà livrée (les fichiers `.flocon` des utilisateurs existent).
- Toute écriture passe par une Action qui déclenche la mise à jour de l'index de recherche (observer Eloquent).
