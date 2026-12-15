# Givre pour VS Code

Coloration syntaxique des fichiers `.givre`, le langage dans lequel HelperBook est décrit (voir [la conception du langage](../../docs/langage/conception.md)). C'est une extension locale : elle n'est pas publiée sur le Marketplace, on l'installe depuis ce dossier.

## Installer

Choisir selon l'endroit où tourne VS Code.

**VS Code Windows, dépôt ouvert par `\\wsl.localhost\…`** (configuration actuelle du projet), depuis PowerShell à la racine du dépôt :

```powershell
powershell -ExecutionPolicy Bypass -File tools\vscode-givre\install.ps1
```

**VS Code en mode Remote - WSL, ou VS Code Linux**, depuis un terminal WSL à la racine du dépôt :

```sh
tools/vscode-givre/install.sh
```

Puis, dans VS Code : `Ctrl+Maj+P` → **Developer: Reload Window**. En ouvrant un fichier `.givre`, la barre d'état affiche « Givre ».

Le script copie l'extension dans le dossier des extensions de l'utilisateur (`helperbook.givre-<version>`) et retire d'abord toute version déjà installée. `-ExecutionPolicy Bypass` est nécessaire parce que Windows bloque par défaut les scripts lus depuis un chemin réseau comme `\\wsl.localhost`.

## Mettre à jour

Après une modification de la grammaire, relancer le script d'installation puis recharger la fenêtre. Monter `version` dans `package.json` n'est pas obligatoire, mais permet de voir dans VS Code quelle version est installée.

## Désinstaller

```powershell
powershell -ExecutionPolicy Bypass -File tools\vscode-givre\install.ps1 -Uninstall
```

ou `tools/vscode-givre/install.sh --uninstall`, puis recharger la fenêtre.

## Ce qui est coloré

| Élément | Exemple | Scope TextMate |
|---|---|---|
| Déclarations | `iteration`, `sheet` | `keyword.declaration` |
| Autres mots-clés | `field`, `instruction`, `develops` | `keyword.other` |
| `required` | | `storage.modifier` |
| Nom d'une itération ou d'une fiche | `Summary`, `Character` | `entity.name.type` |
| Nom d'un champ | `goal` | `variable.other.property` |
| Types connus | `line`, `text`, `number`, `choice` | `support.type` |
| Type inconnu (faute de frappe) | `textt` | `entity.name.type.unknown` |
| Arguments | `lines:`, `min:` | `variable.parameter` |
| Options de `choice` | `main` | `variable.other.enummember` |
| Libellés et consignes | `"Objectif"` | `string.quoted.double` |
| Échappements | `\"`, `\\`, `\n` ; les autres sont marqués invalides | `constant.character.escape` |
| Entiers, intervalles | `3..6` | `constant.numeric`, `keyword.operator.range` |
| Commentaires | `// note` | `comment.line.double-slash` |

Les couleurs elles-mêmes viennent du thème de VS Code. Pour voir le scope d'un mot : `Ctrl+Maj+P` → **Developer: Inspect Editor Tokens and Scopes**.

L'extension règle aussi l'édition : `Ctrl+/` commente la ligne, les accolades, parenthèses et guillemets se ferment seuls, et l'indentation suit les `{ }`.

## Contenu du dossier

| Fichier | Rôle |
|---|---|
| `package.json` | Déclare le langage `givre`, l'associe à l'extension `.givre` |
| `syntaxes/givre.tmLanguage.json` | La grammaire TextMate (coloration) |
| `language-configuration.json` | Commentaires, paires de caractères, indentation |
| `install.ps1`, `install.sh` | Installation et désinstallation |

## Maintenir la grammaire

- **Ajouter un type de champ** : l'ajouter dans `Checker::TYPES` (`src/Givre/Checker.php`) **et** dans le motif `field-type` de la grammaire, sinon il sera coloré comme un type inconnu.
- **Ajouter un mot-clé** : l'ajouter dans `Lexer::KEYWORDS` et dans le motif correspondant de la grammaire (`declaration`, `develops`, `field` ou `keyword`).
- La grammaire ne vérifie rien : les erreurs restent signalées par `php artisan givre:check`.
