# Lot 0 — Socle

**Objectif** : une coquille d'application de bureau qui crée, ouvre, sauvegarde et protège un roman.
**Jalon** : M0 — créer un roman, fermer l'app, rouvrir : tout est là.
**Estimation** : 14 tickets, environ 2 semaines.

> **Point clé à comprendre** : même dans une app de bureau, PHP reste **sans état entre deux requêtes**. Chaque requête Livewire doit donc savoir quel roman est ouvert et reconfigurer la connexion `project`. C'est le rôle du middleware de L0-07.

---

### L0-01 · Spike : NativePHP tourne dans l'environnement de dev  `M`
- [x] **But** : savoir en une journée si la chaîne d'outils fonctionne, avant d'investir. → ✅ [compte rendu](../comptes-rendus/L0-01.md)
- **Tâches** :
  - Créer le projet Laravel (version : voir [D-12](../decisions.md)).
  - `composer require nativephp/desktop` puis `php artisan native:install`.
  - Lancer l'app (`composer native:dev`) depuis WSL avec WSLg.
  - Essayer `php artisan native:build win` (depuis WSL, puis depuis Windows si échec).
  - Noter les commandes exactes et les pièges dans `docs/dev-setup.md`.
- **Accepté si** : une fenêtre native affiche la page d'accueil Laravel ; la conclusion sur le build Windows est écrite dans [D-11](../decisions.md).
- **Dépend de** : —

### L0-02 · Outillage front et qualité  `S`
- [ ] **But** : avoir la pile front et les outils de test prêts.
- **Tâches** : Livewire, Alpine, Tailwind via Vite (aucun CDN) ; Pest ; Pint ; script `composer check` (pint --test + tests).
- **Accepté si** : un composant Livewire de démonstration réagit à un clic dans la fenêtre native ; `composer check` passe.
- **Dépend de** : L0-01

### L0-03 · Couche d'abstraction native  `S`
- [ ] **But** : pouvoir tester sans Electron ([D-05](../decisions.md)).
- **Tâches** : interfaces `WindowGateway`, `DialogGateway`, `NotifierGateway` dans `app/Native/Contracts` ; implémentations NativePHP ; fakes dans `tests/Fakes` ; liaison dans un service provider (fakes en environnement `testing`).
- **Accepté si** : un test Pest vérifie qu'une Action a « ouvert un dialogue » via le fake.
- **Dépend de** : L0-02

### L0-04 · ProjectManager : créer et ouvrir un fichier `.flocon`  `M`
- [ ] **But** : un roman = un fichier SQLite.
- **Tâches** :
  - Connexion `project` dans `config/database.php`.
  - `ProjectManager::create(path, title)`, `open(path)`, `close()`, `current()`.
  - Bascule : modifier la config, `DB::purge('project')`, reconnecter.
  - Migrations du dossier `database/migrations/project/` (écrites à la main et générées par Givre) lancées à l'ouverture (`migrate --database=project --path=...`).
  - Version du fichier ([D-20](../decisions.md)) : avant de migrer, comparer la table `migrations` du fichier aux migrations connues de l'app ; une migration inconnue = fichier plus récent que l'app.
  - Table `project_meta` (sans `schema_version`).
  - Classe de base `ProjectModel` (`$connection = 'project'`).
- **Accepté si** : créer deux romans, basculer de l'un à l'autre, les données ne se mélangent pas ; ouvrir un fichier qui contient une migration inconnue de l'app est refusé avec un message clair, sans modifier le fichier.
- **Tests** : Feature sur `ProjectManager` avec fichiers temporaires.
- **Dépend de** : L0-02 · **Décision** : [D-03](../decisions.md)

### L0-05 · Base de l'application : réglages et romans récents  `S`
- [ ] **But** : se souvenir des romans ouverts.
- **Tâches** : migrations `settings` et `recent_projects` sur la connexion app ; modèles `Setting`, `RecentProject` ; `RecentProject::touch(path, title)`.
- **Accepté si** : ouvrir un roman le place en tête des récents ; un chemin n'apparaît qu'une fois.
- **Dépend de** : L0-04

### L0-06 · Écran d'accueil  `M`
- [ ] **But** : point de départ de l'auteur.
- **Tâches** : composant `Home/Welcome` ; liste des récents (titre, chemin, date) ; bouton « Nouveau roman » (titre + dialogue *Enregistrer sous*) ; bouton « Ouvrir » (dialogue fichier filtré sur `.flocon`) ; récent introuvable affiché grisé, avec « Retirer de la liste ».
- **Accepté si** : les trois parcours fonctionnent dans la fenêtre native.
- **Tests** : Feature avec `FakeDialogGateway`.
- **Dépend de** : L0-03, L0-05

### L0-07 · Cycle de vie du roman ouvert  `M`
- [ ] **But** : chaque requête travaille sur le bon fichier.
- **Tâches** : réglage `current_project_path` ; middleware `EnsureProjectOpen` qui appelle `ProjectManager::open()` (sans relancer les migrations à chaque requête) ou redirige vers l'accueil ; action « Fermer le roman ».
- **Accepté si** : relancer l'app rouvre le dernier roman ; supprimer le fichier pendant que l'app est fermée renvoie à l'accueil avec un message.
- **Dépend de** : L0-04, L0-05

### L0-08 · Layout principal  `M`
- [ ] **But** : la structure visuelle de toute l'app.
- **Tâches** : barre latérale (Flocon, Personnages, Lieux, Scènes, Chapitres, Notes, avec pages vides « à venir ») ; zone centrale ; panneau droit contextuel repliable (contenu vide pour l'instant) ; titre du roman en en-tête ; textes dans `lang/fr/`.
- **Accepté si** : navigation entre les sections sans rechargement complet (`wire:navigate`) ; panneau droit replié/déplié et état mémorisé.
- **Dépend de** : L0-07

### L0-09 · Convention d'autosave + indicateur « Enregistré »  `M`
- [ ] **But** : l'auteur n'a jamais à penser à enregistrer.
- **Tâches** :
  - Trait Livewire `AutoSaves` : `wire:model.live.debounce.1000ms`, méthode `updated()` qui appelle l'Action d'enregistrement.
  - Composant `SaveIndicator` : « Enregistrement… » / « Enregistré » / « Erreur » (événements Livewire).
  - Démonstration sur le champ « Titre du roman » et « Genre » (`project_meta`).
  - Garde-fou : avertissement avant fermeture de la fenêtre si une requête est en cours.
- **Accepté si** : taper puis fermer l'app 2 s après : le texte est là au redémarrage.
- **Tests** : Feature Livewire sur le trait.
- **Dépend de** : L0-08

### L0-10 · Copies de secours  `M`
- [ ] **But** : zéro perte, même en cas de corruption.
- **Tâches** : `BackupService::backup()` avec `VACUUM INTO` vers `AppData/HelperBook/backups/<roman>/<horodatage>.flocon` ; à la fermeture du roman, à la fermeture de l'app, et toutes les 15 min si modifié ; rotation des 10 derniers ; commande de menu « Ouvrir le dossier des sauvegardes ».
- **Accepté si** : 12 sauvegardes successives → il en reste 10, les plus récentes ; une sauvegarde s'ouvre comme un roman normal.
- **Tests** : Feature sur la rotation.
- **Dépend de** : L0-07

### L0-11 · Menus natifs  `S`
- [ ] **But** : l'app se comporte comme un logiciel de bureau.
- **Tâches** : Fichier (Nouveau, Ouvrir, Récents, Fermer le roman, Quitter) ; Édition (rôles natifs couper/copier/coller/annuler) ; Affichage (panneau droit, zoom, plein écran) ; listeners qui relaient les clics vers les Actions.
- **Accepté si** : chaque entrée de menu fonctionne ; raccourcis clavier standards (Ctrl+N, Ctrl+O, Ctrl+W).
- **Dépend de** : L0-06, L0-08

### L0-12 · Spike : raccourci global et seconde fenêtre  `S`
- [ ] **But** : lever le risque technique de la capture rapide (lot 1.5).
- **Tâches** : `GlobalShortcut` Ctrl+Shift+N ouvre une petite fenêtre `quick-capture` toujours au premier plan, qui affiche une route Laravel ; fermeture par Échap.
- **Accepté si** : le raccourci fonctionne app minimisée ; la seconde fenêtre lit la même base que la principale. Résultats notés dans `docs/dev-setup.md`.
- **Dépend de** : L0-07

### L0-13 · Enregistrer explicitement (Ctrl+S) et notification  `S`
- [ ] **But** : rassurer l'auteur qui a le réflexe Ctrl+S.
- **Tâches** : Ctrl+S force les envois en attente puis lance une sauvegarde ; notification native « Roman sauvegardé ».
- **Accepté si** : notification visible ; une sauvegarde de plus dans le dossier.
- **Dépend de** : L0-09, L0-10

### L0-14 · Test de bout en bout du jalon M0  `S`
- [ ] **But** : verrouiller le critère du lot.
- **Tâches** : installer Dusk ; parcours « créer un roman → saisir le titre → fermer → rouvrir → vérifier » (sur l'app web, gateways natifs factices) ; liste de contrôle manuelle dans la fenêtre native.
- **Accepté si** : le test Dusk passe ; la liste manuelle est cochée.
- **Dépend de** : L0-13
