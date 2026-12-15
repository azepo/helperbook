# Modèle de données

## 1. Principe : une seule source de vérité

Le plan d'origine stockait le contenu des étapes du Flocon dans `snowflake_steps.content` **et** créait des personnages et des scènes à partir de ces étapes. Cela crée deux copies d'une même information, qui finissent par diverger.

Règle retenue : **chaque information vit à un seul endroit.** Les étapes du Flocon qui portent sur des personnages ou des scènes sont des **vues** sur les tables `characters` et `scenes`.

| Étape | Où vit la donnée |
|---|---|
| 1 Phrase | `snowflake_steps.content` |
| 2 Paragraphe (5 phrases) | `snowflake_steps.content` |
| 3 Fiches courtes | `characters` (champs Flocon) |
| 4 Synopsis 1 page | `snowflake_steps.content` |
| 5 Synopsis personnages | `characters.synopsis` |
| 6 Synopsis 4 pages | `snowflake_steps.content` |
| 7 Fiches complètes | `characters` + `interviews` |
| 8 Liste des scènes | `scenes` |
| 9 Description des scènes | `scenes.narrative` |
| 10 Premier jet | `scenes.body` (lot 2) |

`snowflake_steps` ne garde pour les étapes 3, 5, 7, 8, 9 et 10 que le **statut** et le drapeau « à revoir ».

## 2. Base de l'application (`nativephp`)

```
settings            key (pk), value (json)
recent_projects     id, path (unique), title, last_opened_at
```

## 3. Base d'un roman (`.flocon`)

```
project_meta        id (toujours 1), title, genre, target_words, schema_version,
                    created_at, updated_at

snowflake_steps     iteration (pk, nom Givre : Summary, Structure…), content (json, nullable),
                    status (todo|doing|done), needs_review (bool), reviewed_source_hash, updated_at

characters          id, name, nickname, age, role, importance (main|secondary|minor),
                    summary_sentence, summary_paragraph, synopsis,
                    motivation, goal, conflict, epiphany,
                    bio (json : physique, psychologie, passé),
                    portrait_media_id (nullable), position, timestamps
character_relations id, character_id, related_id, type, description, timestamps
                    unique(character_id, related_id, type)

interview_templates id, name, description, is_builtin, timestamps
interview_questions id, template_id (nullable → banque de questions si null),
                    question, position
interviews          id, character_id, template_id (nullable), title,
                    story_moment (start|middle|end|other), timestamps
interview_answers   id, interview_id, question (texte copié), answer, position, timestamps

locations           id, parent_id (nullable), name, type, description, history,
                    senses (json : sight, sound, smell, touch, mood), position, timestamps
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

## 4. Choix expliqués

- **`project_meta` au lieu de `projects`** : un fichier = un roman, donc une seule ligne. La liste des romans récents vit dans la base de l'application.
- **`schema_version`** : permet de détecter un fichier créé par une version plus récente de l'app et de refuser de l'ouvrir plutôt que de le corrompre.
- **Images en BLOB dans `media`** : garantit qu'un roman tient dans **un seul fichier** copiable (voir [D-03](decisions.md)). Limite : 5 Mo par image, redimensionnée à l'import.
- **`scenes.pivot`** remplace « acte dérivé des désastres », qui n'était pas défini : l'auteur marque les scènes qui portent les désastres 1, 2 et 3. L'acte d'une scène est **calculé** par sa position relative à ces scènes pivots (Acte 1 avant le désastre 1, 2a jusqu'au 2, 2b jusqu'au 3, Acte 3 après). Rien n'est stocké, donc rien ne diverge.
- **`interview_answers.question` est une copie** du texte de la question : modifier un modèle ne réécrit pas les interviews passées.
- **Banque de questions** : `interview_questions` avec `template_id = null`. Elle manquait dans le schéma d'origine.
- **`character_relations`** : une ligne par relation ; l'affichage montre la relation des deux côtés (A → B s'affiche aussi sur la fiche de B).
- **`mentions`** : table explicite alimentée à l'enregistrement d'un texte, pour pouvoir afficher « mentionné dans… » sans analyser tous les textes.
- **`search_index`** : alimenté par des observers Eloquent via `SearchIndexer`. Le texte riche est réduit à du texte brut avant indexation.
- **`snowflake_steps.iteration`** : une itération est identifiée par son nom Givre, pas par un numéro. Insérer, supprimer ou réordonner des itérations dans le `.givre` ne déplace donc aucune donnée ; l'ordre et le numéro affichés viennent de l'ordre du fichier. Un nom ne se renomme pas (voir [D-18](decisions.md)).
- **`position`** : entier avec trous (10, 20, 30…) pour réordonner sans réécrire toute la table.
