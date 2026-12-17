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

### D-15 · Givre : tables générées en anglais (15/12/2026) — *option `table` remplacée par D-17*
- **Décidé** : les tables générées depuis une `fiche` portent un nom anglais, conforme aux conventions du dépôt et au [modèle de données](modele-de-donnees.md). Le nom ne se déduit pas du nom Givre (`Personnage`) : il est donné par une option `table "characters"` dans la fiche, ajoutée au langage en G-03.
- **Écarté** : tables nommées d'après le nom Givre (`personnages`).
- **Colonnes** : les champs des fiches sont nommés directement en anglais (`champ name "Nom" : ligne`), le libellé restant en français. Écarté : une option de nom par champ.

### D-16 · Givre : migrations incrémentales (15/12/2026)
- **Décidé** : `givre:build` ne modifie jamais une migration déjà générée. Il compare le `.givre` à l'état du dernier build, enregistré dans un fichier de verrou versionné (`givre/helperbook.lock.json`), et produit une nouvelle migration pour chaque **ajout** (fiche, champ).
- **Pourquoi** : les fichiers `.flocon` déjà créés ont exécuté les anciennes migrations ; seule une nouvelle migration les fait évoluer.
- **En v0, refusé avec une erreur claire** : renommer un champ, en supprimer un, changer son type. Une comparaison naïve verrait un renommage comme « suppression + ajout » et perdrait les données. Une syntaxe dédiée viendra quand un besoin réel l'exigera.
- **Itérations** : leurs champs vivent dans le JSON `snowflake_steps.content` ; un ajout ne demande pas de migration. Les mêmes refus s'appliquent.
- **Écarté** : relire les migrations existantes pour reconstituer l'état (fragile).

### D-17 · Givre : langage en anglais, seuls les libellés sont traduits (15/12/2026)
- **Décidé** : tout Givre s'écrit en anglais, comme le code et la base de données : mots-clés (`iteration`, `sheet`, `field`, `instruction`, `develops`, `required`), types (`line`, `text`, `number`, `choice`), arguments (`lines:`), noms des déclarations (`Character`), des champs (`goal`) et des options (`main`). Seuls les **libellés et consignes** entre guillemets sont du texte affiché ; ils passent par un système de traduction (`lang/fr/`).
- **Remplace** : « mots-clés en français » de la [conception](langage/conception.md) (§ 2).
- **Conséquence** : le nom de table se déduit de la fiche (`Character` → `characters`) ; l'option `table "…"` prévue par D-15 n'est plus nécessaire.
- **Inchangé** : les messages d'erreur du compilateur restent en français.
- **Libellés des options** : comme les champs, une option de `choice` porte son libellé après son nom : `choice(main "Principal", secondary "Secondaire")`. Facultatif, comme les autres libellés. Écarté : des traductions écrites à la main hors du fichier `.givre`.

### D-18 · Une itération est identifiée par son nom Givre (15/12/2026)
- **Décidé** : la clé de `snowflake_steps` est le nom de l'itération (`iteration = "Summary"`), et non plus le numéro d'étape `step (1-10)`. L'ordre et le numéro affichés (« itération 2 ») se déduisent de l'ordre du fichier `.givre`, sans être stockés.
- **Pourquoi** : on ajoutera des itérations au fil du projet, parfois au milieu. Avec un numéro, insérer, supprimer ou réordonner décalerait les données des romans existants ; avec le nom, rien ne bouge.
- **Contrepartie** : renommer une itération casserait le lien. Comme pour les champs (D-16), le renommage est refusé en v0 : un nom est définitif.
- **Écarté** : le rang dans le fichier.
- **Conséquences** : schéma mis à jour dans le [modèle de données](modele-de-donnees.md) ; `DEPENDS_ON` est indexé par nom ; les tickets du [lot 1.1](lots/lot-1-1-flocon.md) qui supposent 10 étapes numérotées (création des 10 lignes, route `/flocon/{step}`) sont à revoir, en plus de ce que demande déjà D-14.

### D-19 · Givre : le code généré et le code écrit à la main ne partagent aucun fichier (16/12/2026)
- **Décidé** : un fichier généré n'est jamais modifié à la main ; un fichier écrit à la main n'est jamais réécrit par le générateur.
  - Le code généré vit dans des dossiers à part : `app/Generated/` (classes de base des modèles, registre des itérations, composants Livewire), `resources/views/generated/`, et dans `lang/fr/givre.php`. Il porte un en-tête « ne pas modifier ».
  - **Modèles** : `givre:build` génère `Generated\Models\CharacterBase` ; le modèle `App\Models\Project\Character extends CharacterBase` est écrit à la main. Le générateur le crée vide au premier build s'il n'existe pas, puis n'y touche plus. Relations, observers et accesseurs vont dans la classe écrite à la main.
  - **Itérations** : le générateur produit un registre `App\Generated\Iterations` (ordre, libellés, champs, liens `develops`). `SnowflakeService`, l'assistant et la frise le **lisent**. Cela remplace la « constante `SnowflakeService::DEPENDS_ON` générée » prévue au § 9 de la [conception](langage/conception.md).
  - **Écrans** : un formulaire généré s'utilise tel quel ou s'inclut dans un écran écrit à la main (fiche personnage avec ses onglets).
  - **Migrations** : déjà couvertes par D-16 (créées une fois, jamais réécrites).
- **Pourquoi** : les lots 1.2 et 1.4 ajoutent du comportement aux fiches (relations, portrait, indexation de recherche). Si le générateur réécrivait `Character.php`, chaque `givre:build` effacerait ce travail. Écrire dans un fichier écrit à la main (la constante `DEPENDS_ON`) pose le même problème.
- **Écarté** : des zones protégées par des commentaires dans un même fichier (fragile, illisible) ; des traits générés (moins lisibles que l'héritage pour `$fillable` et les casts).
- Détails : [architecture § 2.1](architecture.md).

### D-20 · Version d'un fichier `.flocon` : la table `migrations` (16/12/2026)
- **Décidé** : on ne stocke pas de `schema_version` dans `project_meta`. À l'ouverture, `ProjectManager` compare la table `migrations` du fichier aux migrations que connaît l'application : une migration inconnue signifie que le fichier vient d'une version plus récente, et l'ouverture est refusée avec un message clair. Sinon, les migrations manquantes sont appliquées.
- **Pourquoi** : avec Givre, des migrations sont générées au fil des builds ; un numéro de version tenu à la main serait oublié. La table `migrations` est déjà exacte.
- **Conséquence** : le ticket [L0-04](lots/lot-0-socle.md) (table `project_meta` avec `schema_version`) est à ajuster ; son critère d'acceptation reste le même.
- **Écarté** : `schema_version` incrémentée à la main ou par `givre:build`.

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

### D-21 · Givre : le type `text` est du texte brut — *proposé : oui en v0, un type `richtext` plus tard si besoin*
- **Pour** : les zones générées restent de simples `<textarea>` ; le JSON de `snowflake_steps.content` reste lisible ; le compteur de mots est trivial.
- **Contre** : si l'auteur veut de l'italique dans un synopsis, il faudra un type `richtext` et convertir les champs concernés (texte brut → JSON TipTap, conversion sans perte).
- **Lien** : [D-06](#d-06--format-du-texte-riche--proposé--json-prosemirror-tiptap-avec-copie-texte-brut) fixe le format du texte riche ; `richtext` le reprendra.
- **À trancher avant** : G-04 (génération des écrans).

### D-08 · Éditeur minimal par scène dès le lot 1 ? — *proposé : non*
- Le lot 1 vise la conception. Un éditeur minimal ajoute environ une semaine. À réévaluer au jalon M2.

### D-09 · Plateformes cibles — *proposé : Windows d'abord, Linux en bonus, macOS plus tard*
- macOS exige un compte développeur Apple payant pour signer et notariser.
- **À trancher avant** : L1.7-06 (build installateur).

### D-10 · Langue de l'interface — *proposé : français seul, mais textes dans `lang/fr/`*
- Le bilinguisme reste possible sans refonte.

