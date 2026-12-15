# Environnement de développement

Résultat du spike [L0-01](lots/lot-0-socle.md). Compte rendu détaillé : [docs/comptes-rendus/L0-01.md](comptes-rendus/L0-01.md).

## Versions validées (23/11/2026)

| Outil | Version | Remarque |
|---|---|---|
| Windows 11 + WSL2 | Ubuntu 26.04.1, noyau 6.6.87 | WSLg 1.0.71 actif (`DISPLAY=:0`) |
| PHP (WSL) | 8.5.4 | **extension `sqlite3` obligatoire**, voir piège 1 |
| Composer | 2.9.5 | |
| Node / npm | 22.22.1 / 9.2.0 | |
| Laravel | 13.43.0 | |
| nativephp/desktop | 2.5.0 | Electron 45.0.0, electron-builder 26.18 |
| PHP embarqué | 8.5.13 (musl, statique) | téléchargé depuis `bin.nativephp.com`, contient `pdo_sqlite` |

## Installation depuis zéro

```bash
# 1. Prérequis système (une fois)
sudo apt install php8.5-sqlite3

# 2. Dépendances
composer install
npm install
cp .env.example .env && php artisan key:generate

# 3. NativePHP (Electron + PHP embarqué)
php artisan native:install --no-interaction

# 4. Contournement du piège 2 : télécharger le binaire Electron
(cd vendor/nativephp/desktop/resources/electron/node_modules/electron && node install.js)

# 5. Base de l'application native
php artisan native:migrate
```

## Lancer l'application

```bash
composer native:dev      # Vite + Electron ; la fenêtre apparaît via WSLg
```

En mode dev, la base NativePHP est `database/nativephp.sqlite` (dans le dépôt, ignorée par git) ; le stockage est dans `~/.config/laravel-dev/`.

Arrêt : `Ctrl+C`. Si des processus restent (fenêtre fantôme, port 4000 ou 8100 occupé) :

```bash
pkill -9 -f 'resources/electron/node_modules'; pkill -9 -f 'build/php/php'; rm -f public/hot
```

## Langage Givre

```bash
php artisan givre:check            # vérifie givre/helperbook.givre
php artisan givre:check --arbre    # affiche aussi l'arbre, réécrit en Givre
```

Coloration des fichiers `.givre` dans VS Code : extension locale dans `tools/vscode-givre/`, à installer une fois par poste (voir [son README](../tools/vscode-givre/README.md)). Avec VS Code Windows, depuis PowerShell à la racine du dépôt :

```powershell
powershell -ExecutionPolicy Bypass -File tools\vscode-givre\install.ps1
```

## Pièges rencontrés

1. **PHP système sans SQLite.** `php8.5-sqlite3` n'est pas installé par défaut. L'app native démarre quand même (le PHP embarqué a SQLite), mais `native:migrate` échoue et `native:dev` écrit ~12 erreurs `could not find driver` par seconde dans le journal. → `sudo apt install php8.5-sqlite3`.
2. **Binaire Electron absent après `native:install`.** Le `.npmrc` de Laravel contient `ignore-scripts=true` ; avec npm 9, le post-install d'Electron ne s'exécute pas (`node_modules/electron/dist` vide), sans aucune erreur. → lancer `node install.js` (étape 4), ou passer à npm ≥ 11 qui respecte `allow-scripts`.
3. **Fichier `public/hot` orphelin = fenêtre invisible.** Si Vite est arrêté mais que `public/hot` existe, la page attend des scripts qui ne répondent jamais ; NativePHP n'affiche la fenêtre qu'au `did-finish-load` : rien n'apparaît, sans erreur. → `rm -f public/hot`, ou toujours passer par `composer native:dev`.
4. **Ne pas lancer `native:dev` en arrière-plan d'un terminal** (`cmd &`, `timeout` sans `--foreground`) : Vite et Electron reçoivent SIGTTIN et sont suspendus (état `T`). Même symptôme que le piège 3.
5. **Processus orphelins.** Après un plantage, Electron ignore SIGTERM ; utiliser `pkill -9` (voir plus haut).
6. **Version du PHP embarqué = version du PHP système** (`PHP_MAJOR.PHP_MINOR`). Changer de PHP dans WSL change le PHP livré aux utilisateurs.
7. **Polices externes.** Le squelette Laravel 13 charge « Instrument Sans » depuis `fonts.bunny.net` (`vite.config.js`, directive `@fonts`). À retirer en L0-02 : l'app doit fonctionner hors ligne.
8. **Bruit sans gravité** : `Your 131072x1 screen size is bogus`, `dri3 extension not supported`, `WebGL1 blocklisted`, 404 sur `/.well-known/appspecific/com.chrome.devtools.json` (outils de dev Chromium).

## Build Windows

```bash
php artisan native:build win x64      # ~45 s ; sortie dans nativephp/electron/dist/
```

| Produit | Depuis WSL sans Wine | Utilisation |
|---|---|---|
| `dist/win-unpacked/laravel.exe` (~460 Mo, PHP embarqué) | ✅ | Copier le dossier sous Windows et lancer l'exe : testé, fonctionne |
| `dist/<App>-<version>-setup.exe` (installateur NSIS) | ❌ `spawn wine ENOENT` | Nécessite Wine (`sudo apt install wine`, non testé) ou une CI Windows |

⚠️ `native:build` renvoie **0 même en échec** et laisse un `setup.exe` de quelques centaines de Ko, inutilisable. Toujours vérifier la taille du fichier.

Pour lancer l'exe Windows depuis un terminal VS Code, retirer d'abord `ELECTRON_RUN_AS_NODE` (VS Code définit cette variable, et l'exe se comporte alors comme Node : `bad option`).
