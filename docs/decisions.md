# Décisions

Format court inspiré des ADR (*Architecture Decision Records*) : on note **ce qui a été décidé, pourquoi, et ce qu'on a écarté**. Une décision ne se supprime pas ; si elle change, on en écrit une nouvelle qui la remplace.

## Décisions prises

### D-01 · NativePHP Desktop v2 (paquet `nativephp/desktop`)
- **Pourquoi** : la v1 (`nativephp/electron`) est remplacée ; la v2 est la version maintenue.
- **Écarté** : Tauri ou Electron + Node pur (il faudrait quitter PHP).

### D-02 · Une seule source de vérité pour les données du Flocon
- Les étapes 3, 5, 7, 8, 9 sont des vues sur `characters` et `scenes`. Voir [modèle de données §1](modele-de-donnees.md).
- **Écarté** : copier le contenu des étapes dans les fiches (risque de divergence).

### D-04 · Acte d'une scène calculé à partir de scènes pivots
- Voir [modèle de données §4](modele-de-donnees.md).

### D-05 · Abstraction des appels natifs (`app/Native/`)
- **Pourquoi** : rendre testable sans Electron ; Dusk ne pilote pas la fenêtre native.

### D-07 · Recherche globale déplacée en fin de lot 1
- **Pourquoi** : le plan d'origine la plaçait au lot 0 alors qu'il n'y a encore rien à chercher, et la répétait au sprint 8. Elle est faite une fois en L1.7, quand toutes les entités existent. Les observers d'indexation sont posés dès chaque module.

## Décisions à trancher

Chaque décision a une **proposition par défaut** : sans réponse, on applique celle-ci.

### D-03 · Format projet : un fichier `.flocon` par roman — *proposé : oui, images en BLOB*
- **Pour** : un roman = un fichier, facile à sauvegarder, envoyer, mettre sur une clé.
- **Contre** : fichier plus lourd si beaucoup d'images ; une base unique simplifierait les vues multi-romans.
- **Alternative** : un dossier `MonRoman.flocon/` contenant `roman.sqlite` + `media/`.
- **À trancher avant** : L0-04.

### D-06 · Format du texte riche — *proposé : JSON ProseMirror (TipTap), avec copie texte brut*
- **Pour** : structure exploitable pour les exports DOCX/EPUB du lot 3 et le comptage de mots.
- **Contre** : moins lisible que du HTML si on ouvre la base à la main.
- **À trancher avant** : L1.5-02 (premier usage du texte riche).

### D-08 · Éditeur minimal par scène dès le lot 1 ? — *proposé : non*
- Le lot 1 vise la conception. Un éditeur minimal ajoute environ une semaine. À réévaluer au jalon M2.

### D-09 · Plateformes cibles — *proposé : Windows d'abord, Linux en bonus, macOS plus tard*
- macOS exige un compte développeur Apple payant pour signer et notariser.
- **À trancher avant** : L1.7-06 (build installateur).

### D-10 · Langue de l'interface — *proposé : français seul, mais textes dans `lang/fr/`*
- Le bilinguisme reste possible sans refonte.

### D-11 · Environnement de développement sous WSL — *à valider par le spike L0-01*
- Le dépôt est dans WSL (Ubuntu). Lancer Electron depuis WSL demande WSLg ; construire un `.exe` Windows depuis Linux peut demander Wine.
- **Options** : (a) développer dans WSL avec WSLg et construire l'installateur sous Windows ; (b) tout faire sous Windows natif (PHP + Node Windows) ; (c) construire via une CI GitHub Actions sur runner Windows.
- **Proposé** : (a) pour le quotidien, (c) pour les builds.

### D-12 · Versions de Laravel / Livewire — *à fixer en L0-01*
- Prendre la dernière version stable de Laravel **supportée par NativePHP Desktop v2** à la date du démarrage, et Livewire 3 ou 4 selon la compatibilité.
