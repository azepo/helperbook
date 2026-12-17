# Modèle de données

## 1. Principe : une seule source de vérité

Le plan d'origine stockait le contenu des étapes du Flocon dans `snowflake_steps.content` **et** créait des personnages et des scènes à partir de ces étapes. Cela crée deux copies d'une même information, qui finissent par diverger.

Règle retenue : **chaque information vit à un seul endroit** ([D-02](decisions.md)). Les itérations du Flocon qui portent sur des personnages ou des scènes sont des **vues** sur les tables `characters` et `scenes`.

Les itérations sont identifiées par leur **nom Givre**, jamais par un numéro ([D-18](decisions.md)). Leur ordre et leur numéro affichés viennent de l'ordre du fichier `givre/helperbook.givre`.

| Itération | Nom Givre | Où vit la donnée | État |
|---|---|---|---|
| Résumé en quelques lignes | `Summary` | `snowflake_steps.content` | décrite en Givre |
| Début, milieu, fin (trois blocs, [D-14](decisions.md)) | `Structure` | `snowflake_steps.content` | décrite en Givre |
| Fiches personnages courtes | à nommer | `characters` | vue, lot 1.2 (construction Givre à créer) |
| Synopsis développé (ex-étape 4) | à nommer | `snowflake_steps.content` | itération à décrire, lot 1.1 |
| Synopsis des personnages | à nommer | `characters.synopsis` | vue, lot 1.2 |
| Synopsis long (ex-étape 6) | à nommer | `snowflake_steps.content` | itération à décrire, lot 1.1 |
| Fiches personnages complètes | à nommer | `characters` + `interviews` | vue, lots 1.2 / 1.3 |
| Liste des scènes | à nommer | `scenes` | vue, lot 1.6 |
| Description des scènes | à nommer | `scenes.narrative` | vue, lot 1.6 |
| Premier jet | à nommer | `scenes.body` | lot 2 |

Pour les itérations « vues », `snowflake_steps` ne garde que le **statut** et le drapeau « à revoir ». Décrire en Givre une itération qui porte sur une fiche demandera une construction nouvelle (ticket G-06 ou suivant, ouvert par le lot 1.2).

## 2. Qui fait autorité sur le schéma

| Tables | Référence | Créées par |
|---|---|---|
| Fiches décrites en Givre : `characters`, `locations` (et les suivantes) | **`givre/helperbook.givre`** | migrations générées `*_givre_*` ([D-16](decisions.md)) |
| Contenu des itérations : clés du JSON `snowflake_steps.content` | **`givre/helperbook.givre`** (noms des champs) | aucune migration : un champ ajouté est une clé de plus |
| Tout le reste (`project_meta`, `snowflake_steps`, relations, interviews, médias, scènes, notes…) | **ce document** | migrations écrites à la main |

Pour une table décrite en Givre, **ce document ne fait que résumer**. En cas d'écart, c'est le `.givre` qui a raison. Les colonnes indiquées « prévues » ci-dessous ne sont pas encore dans le `.givre` : elles y seront ajoutées par le lot qui en a besoin (règle de croissance).

Une colonne de lien vers une autre table (`parent_id`, `portrait_media_id`…) reste écrite à la main tant que Givre ne sait pas décrire un lien.

## 3. Base de l'application (`nativephp`)

```
settings            key (pk), value (json)
recent_projects     id, path (unique), title, last_opened_at
```

## 4. Base d'un roman (`.flocon`)

Légende : **[G]** colonne générée depuis le `.givre` ; **[G prévu]** à ajouter au `.givre` par le lot indiqué ; sans marque, écrite à la main.

```
migrations          table Laravel : migrations reçues par le fichier, sert de version (D-20)

project_meta        id (toujours 1), title, genre, target_words, created_at, updated_at

snowflake_steps     iteration (pk, nom Givre : Summary, Structure…), content (json, nullable,
                    une clé par champ Givre), status (todo|doing|done), needs_review (bool),
                    reviewed_source_hash, updated_at
                    → une ligne est créée au premier enregistrement de l'itération, pas d'avance

characters          id, position, timestamps
                    [G]       name, importance (main|secondary|minor), goal, conflict, description
                    [G prévu, lot 1.2] nickname, age, role (protagonist|antagonist|ally|mentor|love|other),
                              summary_sentence, summary_paragraph, synopsis, motivation, epiphany,
                              bio (json : physique, psychologie, passé — ou trois champs text, à voir en 1.2)
                    portrait_media_id (nullable)
character_relations id, character_id, related_id, type, description, timestamps
                    unique(character_id, related_id, type)

interview_templates id, name, description, is_builtin, timestamps
interview_questions id, template_id (nullable → banque de questions si null),
                    question, position
interviews          id, character_id, template_id (nullable), title,
                    story_moment (start|middle|end|other), timestamps
interview_answers   id, interview_id, question (texte copié), answer, position, timestamps

locations           id, parent_id (nullable), position, timestamps
                    [G]       name, description, atmosphere
                    [G prévu, lot 1.4] type, history, senses (json : sight, sound, smell, touch)
character_location  character_id, location_id

media               id, mime, data (blob), width, height, caption, timestamps
location_media      location_id, media_id, position

chapters            id, position, title, target_words, summary, timestamps
scenes              id, chapter_id (nullable), position, title,
                    pov_character_id (nullable), location_id (nullable),
                    story_moment, pivot (null|disaster1|disaster2|disaster3),
                    goal, conflict, disaster, reaction, dilemma, decision,
                    narrative, est_words, status, timestamps
scene_character     scene_id, character_id

notes               id, title, body (json/html), color, status (idea|kept|used|dropped),
                    is_pinned, position, timestamps
notables            note_id, notable_type, notable_id          (polymorphe)
tags                id, name (unique)
taggables           tag_id, taggable_type, taggable_id         (polymorphe)
mentions            source_type, source_id, target_type, target_id  (mentions @)

search_index        table virtuelle FTS5 : entity_type, entity_id, title, body
```

Les colonnes `id`, `position` et les timestamps d'une table générée sont ajoutés par le générateur ; `id`, `created_at` et `updated_at` sont réservés en Givre (règle G011).

## 5. Choix expliqués

- **`project_meta` au lieu de `projects`** : un fichier = un roman, donc une seule ligne. La liste des romans récents vit dans la base de l'application.
- **Pas de `schema_version`** ([D-20](decisions.md)) : la table `migrations` du fichier dit déjà quelles migrations il a reçues. Un fichier qui contient une migration inconnue de l'application vient d'une version plus récente : on refuse de l'ouvrir plutôt que de le corrompre. Rien à incrémenter à la main, même quand `givre:build` ajoute une migration.
- **Images en BLOB dans `media`** : garantit qu'un roman tient dans **un seul fichier** copiable (voir [D-03](decisions.md)). Limite : 5 Mo par image, redimensionnée à l'import.
- **`scenes.pivot`** remplace « acte dérivé des désastres », qui n'était pas défini : l'auteur marque les scènes qui portent les désastres 1, 2 et 3. L'acte d'une scène est **calculé** par sa position relative à ces scènes pivots (Acte 1 avant le désastre 1, 2a jusqu'au 2, 2b jusqu'au 3, Acte 3 après). Rien n'est stocké, donc rien ne diverge. *À revoir au lot 1.6* : les trois désastres venaient des cinq phrases de l'ancienne étape 2, remplacées par trois blocs ([D-14](decisions.md)).
- **`interview_answers.question` est une copie** du texte de la question : modifier un modèle ne réécrit pas les interviews passées.
- **Banque de questions** : `interview_questions` avec `template_id = null`. Elle manquait dans le schéma d'origine.
- **`character_relations`** : une ligne par relation ; l'affichage montre la relation des deux côtés (A → B s'affiche aussi sur la fiche de B).
- **`role` et `importance`** sont deux axes différents : la fonction dans l'histoire (protagoniste, mentor…) et la place dans le récit (principal, figurant).
- **`locations.atmosphere` et l'ancien `senses.mood`** disaient la même chose : `mood` est retiré de `senses`, l'ambiance vit dans `atmosphere` (déjà décrite en Givre).
- **`mentions`** : table explicite alimentée à l'enregistrement d'un texte, pour pouvoir afficher « mentionné dans… » sans analyser tous les textes.
- **`search_index`** : alimenté par des observers Eloquent via `SearchIndexer`, posés dans les modèles écrits à la main (jamais dans les classes générées, [D-19](decisions.md)). Le texte riche est réduit à du texte brut avant indexation.
- **`snowflake_steps.iteration`** : une itération est identifiée par son nom Givre, pas par un numéro. Insérer, supprimer ou réordonner des itérations dans le `.givre` ne déplace donc aucune donnée ; l'ordre et le numéro affichés viennent de l'ordre du fichier. Un nom ne se renomme pas (voir [D-18](decisions.md)).
- **`snowflake_steps.content`** : les champs `text` de Givre y sont stockés en texte brut en v0 ([D-21](decisions.md)).
- **`position`** : entier avec trous (10, 20, 30…) pour réordonner sans réécrire toute la table.
