#!/usr/bin/env bash
# Installe (ou désinstalle) l'extension Givre pour un VS Code qui tourne côté Linux
# (VS Code Linux, ou VS Code Windows en mode Remote - WSL).
#   tools/vscode-givre/install.sh               # installe
#   tools/vscode-givre/install.sh --uninstall   # désinstalle
# Dossier cible : $VSCODE_EXTENSIONS_DIR, sinon ~/.vscode-server/extensions s'il existe,
# sinon ~/.vscode/extensions. Puis, dans VS Code : « Developer: Reload Window ».
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

field() { sed -n "s/^ *\"$1\": *\"\([^\"]*\)\".*/\1/p" "$here/package.json" | head -n 1; }
id="$(field publisher).$(field name)"
version="$(field version)"

if [[ -n "${VSCODE_EXTENSIONS_DIR:-}" ]]; then
    dir="$VSCODE_EXTENSIONS_DIR"
elif [[ -d "$HOME/.vscode-server/extensions" ]]; then
    dir="$HOME/.vscode-server/extensions"
else
    dir="$HOME/.vscode/extensions"
fi

# Retire toute version déjà installée, pour ne jamais en avoir deux.
rm -rf "$dir/$id"-*

if [[ "${1:-}" == "--uninstall" ]]; then
    echo "Extension $id désinstallée de $dir. Rechargez la fenêtre de VS Code."
    exit 0
fi

target="$dir/$id-$version"
mkdir -p "$target"
cp -r "$here/package.json" "$here/language-configuration.json" "$here/README.md" "$here/syntaxes" "$target/"

echo "Extension $id $version installée dans $target."
echo "Dans VS Code : Ctrl+Maj+P puis « Developer: Reload Window »."
