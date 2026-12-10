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

### D-11 · Environnement de développement sous WSL (conclu par le spike L0-01, 23/11/2026)
- **Décidé** : on développe dans WSL avec WSLg (`composer native:dev`). L'**installateur** Windows se construit par une CI GitHub Actions sur runner Windows (option c), avec Wine dans WSL comme solution de repli locale.
- **Constaté** : depuis WSL, `native:build win` produit une application Windows qui fonctionne (`win-unpacked/laravel.exe`, testée sous Windows). Seule l'étape installateur NSIS demande Wine.
- **Écarté** : (b) tout sous Windows natif, parce que c'est inutile tant que WSL suffit.
- Détails : [compte rendu L0-01](comptes-rendus/L0-01.md), [dev-setup.md](dev-setup.md).

### D-12 · Versions (fixées en L0-01, 23/11/2026)
- **Laravel 13** (13.43), **nativephp/desktop 2.5** (Electron 45, PHP embarqué 8.5), **Livewire 4** (4.4.x, compatible Laravel 13, installé en L0-02).
- PHP 8.5 en dev : la version du PHP embarqué suit celle du PHP de WSL.

### D-13 · Givre, un langage propre à HelperBook (10/12/2026)
- **Décidé** : les écrans et les données de HelperBook sont décrits dans un langage dédié, **Givre** (fichiers `.givre`), compilé vers du PHP Laravel. Le compilateur est écrit en PHP, dans `src/Givre/`, sans dépendance à Laravel.
- **Pourquoi** : envie de créer un langage ; HelperBook lui donne un but. Règle : une construction n'entre dans le langage que si HelperBook l'utilise.
- **Écarté** : un langage interprété avec son propre moteur d'exécution (on perdrait NativePHP et tout l'écosystème Laravel).
- Détails : [conception du langage](langage/conception.md), [lot G](lots/lot-g-langage.md).

### D-14 · Itération 2 : trois blocs début, milieu, fin (10/12/2026)
- **Décidé** : l'itération 1 est un résumé de quelques lignes ; l'itération 2 le développe en **trois blocs** de quelques lignes : début, milieu, fin. On affine ensuite, itération après itération.
- **Remplace** : pour l'étape 2, les cinq phrases (situation, trois désastres, fin) du [lot 1.1](lots/lot-1-1-flocon.md). Les tickets L1.1-05 à L1.1-08 sont à revoir en conséquence (le synopsis d'une page développerait 3 blocs et non 5).
- Fiches personnage et lieu décrites dès la v0 de Givre.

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

