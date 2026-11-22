HelperBook — Plan produit et technique
Logiciel de bureau (client lourd) d'aide à l'écriture de roman, basé sur la méthode Flocon (Snowflake). Stack : NativePHP Desktop + Laravel. Ce fichier sert de référence pour le développement avec Claude Code.

1. Vision
Un logiciel hors ligne qui accompagne l'auteur de l'idée en une phrase jusqu'au manuscrit découpé en chapitres.

Principes

Local d'abord : un fichier SQLite par roman, aucun compte, aucun cloud.
Méthode guidante, pas enfermante : on peut suivre le Flocon pas à pas ou naviguer librement.
Tout est relié : notes, personnages, lieux, scènes et chapitres se référencent entre eux.
Zéro perte : sauvegarde automatique et copies de secours.
2. Stack technique
Couche	Choix
Runtime desktop	NativePHP Desktop (Electron)
Framework	Laravel 12 (PHP 8.3+)
UI	Livewire 3 + Alpine.js + Tailwind CSS
Éditeur riche	TipTap (intégré via Alpine)
Glisser-déposer	SortableJS (livewire-sortable)
Stockage	SQLite, un fichier .flocon par roman
Recherche	SQLite FTS5
Tests	Pest (unitaires/feature) + Laravel Dusk (E2E)
API NativePHP utilisées dès le lot 1

GlobalShortcut : capture rapide de note (Ctrl+Shift+N), même app en arrière-plan
Menu : menus natifs Fichier / Édition / Affichage
Dialog : ouvrir / créer un projet
Window : fenêtre secondaire « Tableau de notes » et fenêtre de capture rapide
Notification : confirmation de sauvegarde
3. Découpage en lots
Lot	Thème	Contenu	Estimation (dev solo)
Lot 0	Socle	Installation NativePHP, gestion des projets, autosave, backups	1–2 sem.
Lot 1	Concevoir le roman	Flocon, personnages + interviews, lieux, notes épinglées, scènes + chapitrage	6–8 sem.
Lot 2	Écrire	Éditeur par scène, objectifs de mots, mode focus, statuts de révision	3–4 sem.
Lot 3	Produire	Export DOCX / PDF / EPUB / Markdown, compilation, snapshots de versions	3 sem.
Lot 4	Analyser	Chronologie, présence des personnages par chapitre, graphe des relations, cartes	4 sem.
Lot 5	Optionnel	Assistant IA, synchronisation, thèmes	à définir
L'étape 10 du Flocon (« écrire le premier jet ») relève du lot 2. Option : avancer un éditeur minimal par scène dans le lot 1 (+1 semaine).

4. Lot 0 — Socle
 Créer le projet Laravel 12 + installer NativePHP Desktop (composer require nativephp/electron, php artisan native:install)
 Installer Livewire 3, Tailwind, Alpine
 Écran d'accueil : romans récents, « Nouveau roman », « Ouvrir »
 ProjectManager : un roman = un fichier SQLite ; bascule dynamique de connexion ; migrations appliquées à l'ouverture
 Autosave (debounce 1 s) + indicateur « Enregistré »
 Backup horodaté à la fermeture (conserver les 10 derniers)
 Layout : barre latérale (Flocon, Personnages, Lieux, Scènes, Chapitres, Notes) + zone centrale + panneau droit contextuel
 Recherche globale Ctrl+K (FTS5)
 Menus natifs
Critère de fin : créer un roman, fermer l'app, rouvrir → tout est là.

5. Lot 1 — Concevoir le roman
5.1 Module Flocon (Snowflake)
Assistant en 10 étapes. Chaque étape affiche : consigne, exemple, champ de saisie, texte de l'étape précédente en référence.

#	Étape	Saisie	Sortie
1	Résumé en une phrase	1 phrase (~15 mots), compteur	Pitch
2	Résumé en un paragraphe	5 champs : situation, désastre 1, désastre 2, désastre 3, fin	Structure en 3 actes
3	Fiches personnages courtes	Nom, arc, motivation, objectif, conflit, révélation, résumé 1 phrase	Crée les personnages (5.2)
4	Synopsis d'une page	Chaque phrase de l'étape 2 → un paragraphe (5 blocs pré-remplis)	Synopsis court
5	Synopsis des personnages	Une page par personnage principal, histoire de son point de vue	Champ de la fiche personnage
6	Synopsis de 4 pages	Chaque paragraphe de l'étape 4 → une page	Synopsis long
7	Fiches personnages complètes	Fiche détaillée + interviews	Bible des personnages
8	Liste des scènes	Tableau de scènes à partir du synopsis long	Crée les scènes (5.5)
9	Description des scènes	Description narrative par scène	Champ de la scène
10	Premier jet	Lien vers la rédaction (lot 2)	—
Fonctionnalités

 Progression visuelle (frise des 10 étapes, statut : à faire / en cours / validée)
 Vue en cascade : étape N affichée à côté de l'étape N-1 qu'elle développe
 Signalement « à revoir » des étapes aval quand une étape amont est modifiée
 Passerelles : l'étape 3 crée les fiches personnages, l'étape 8 crée les scènes (pas de ressaisie)
5.2 Personnages et interviews
Fiche personnage

 Identité : nom, surnom, âge, rôle (protagoniste, antagoniste, allié…), portrait
 Champs Flocon : motivation, objectif, conflit, révélation, résumés 1 phrase / 1 paragraphe / 1 page
 Physique, psychologie, passé (JSON libre structuré)
 Relations vers d'autres personnages (type + description)
 Onglet Interviews
Module Interview

 Lancer une interview depuis un modèle de questionnaire ; affichage façon conversation (question de l'auteur / réponse dans la voix du personnage)
 Modèles fournis et modifiables (seeder) :
Première rencontre — « Comment vous présenteriez-vous à un inconnu ? », « Qu'est-ce qui vous met en colère ? »
Passé — « Quel est votre plus ancien souvenir ? », « De quoi avez-vous honte ? »
Désirs et peurs — « Que voulez-vous plus que tout ? », « Que feriez-vous pour l'obtenir ? »
Face au conflit — « Que pensez-vous de [antagoniste] ? »
Questionnaire de Proust
 Ajout de questions libres en cours d'interview
 Plusieurs interviews par personnage, avec « moment de l'histoire » (début, milieu, fin)
 Épingler une réponse → crée une note épinglée liée au personnage
 Banque de questions commune au roman
5.3 Fiches de lieux
 Identité : nom, type (région, ville, bâtiment, pièce…), lieu parent (hiérarchie Pays > Ville > Maison > Cuisine)
 Description sensorielle guidée : vue, sons, odeurs, toucher, ambiance
 Histoire et signification dans le récit
 Galerie d'images de référence
 Liens : personnages associés ; scènes qui s'y déroulent (automatique)
 Vue arborescente
5.4 Notes et épingles
 Capture rapide via raccourci global Ctrl+Shift+N (mini-fenêtre)
 Note : titre facultatif, texte riche, couleur, étiquettes (#intrigue, #dialogue, #à-vérifier…)
 Épinglage global : note toujours visible dans le panneau droit
 Épinglage contextuel : à un personnage, lieu, scène, chapitre ou étape du Flocon (lien polymorphe)
 Tableau de liège : grille, filtres (étiquette, couleur, entité liée, épinglée), glisser-déposer
 Statut : idée / retenue / utilisée / abandonnée ; une note « utilisée » est reliée à sa scène
 Mentions @ vers personnages, lieux, scènes
5.5 Scènes et chapitrage
Scène

 Titre, personnage point de vue, lieu, moment de l'histoire, personnages présents
 Structure scène / séquelle (Dwight Swain) :
scène : objectif, conflit, désastre
séquelle : réaction, dilemme, décision
 Description narrative (étape 9), mots estimés, statut
 Acte (1, 2a, 2b, 3) dérivé des désastres de l'étape 2
Chapitrage

 Vue tableau : colonnes = chapitres, cartes = scènes ; glisser-déposer entre et dans les chapitres
 Colonne « Non classées »
 Aide au découpage (suggestions désactivables) :
une scène par chapitre / scène + séquelle par chapitre
découpage selon un nombre de mots cible par chapitre
repères des 3 désastres sur la frise (~25 %, 50 %, 75 %)
 Indicateurs par chapitre : nb de scènes, mots estimés, personnages présents, alternance des points de vue
 Vue liste triable des scènes (type tableur, étape 8)
6. Modèle de données (lot 1)
projects            id, title, genre, target_words, created_at
snowflake_steps     id, step (1-10), content (json), status, needs_review, updated_at
characters          id, name, nickname, age, role, summary_sentence, summary_paragraph,
                    synopsis, motivation, goal, conflict, epiphany, bio (json), portrait_path
character_relations id, character_id, related_id, type, description
interview_templates id, name, is_builtin
interview_questions id, template_id, question, position
interviews          id, character_id, template_id, title, story_moment, created_at
interview_answers   id, interview_id, question, answer, position
locations           id, parent_id, name, type, senses (json), history, description
location_images     id, location_id, path, caption
scenes              id, chapter_id (nullable), position, title, pov_character_id,
                    location_id, act, goal, conflict, disaster,
                    reaction, dilemma, decision, narrative, est_words, status
scene_character     scene_id, character_id
chapters            id, position, title, target_words, summary
notes               id, title, body, color, status, is_pinned, position, created_at
notables            note_id, notable_type, notable_id          (polymorphe)
tags                id, name
taggables           tag_id, taggable_type, taggable_id         (polymorphe)
7. Arborescence du code
app/
  Models/            Project, SnowflakeStep, Character, CharacterRelation, Interview,
                     InterviewTemplate, Location, Scene, Chapter, Note, Tag
  Livewire/
    Snowflake/       Wizard, Step1 … Step10
    Characters/      Index, Sheet, InterviewSession
    Locations/       Tree, Sheet
    Notes/           Board, QuickCapture, PinnedPanel
    Structure/       ChapterBoard, SceneList, SceneSheet
  Services/
    ProjectManager       ouverture / création / bascule de base SQLite
    SnowflakeService     propagation entre étapes, signalement « à revoir »
    ChapteringService    suggestions de découpage
  Providers/
    NativeAppServiceProvider.php   fenêtres, menus, raccourcis globaux
database/
  migrations/
  seeders/InterviewTemplatesSeeder.php
tests/
  Feature/  Unit/  Browser/
8. Planning du lot 1 (sprints d'une semaine)
Sprint 1 — Modèles et migrations, layout, étapes 1 et 2 du Flocon
Sprint 2 — Fiches personnages + étape 3 (création automatique)
Sprint 3 — Interviews (modèles, séance, banque de questions)
Sprint 4 — Lieux (arborescence, fiches sensorielles, images)
Sprint 5 — Notes (capture rapide, épingles, tableau, mentions)
Sprint 6 — Étapes 4 à 7 du Flocon, vue en cascade, « à revoir »
Sprint 7 — Scènes (étapes 8–9) + tableau de chapitrage
Sprint 8 — Aide au découpage, recherche globale, stabilisation, build installateur
Définition de terminé (lot 1) : un auteur va de la phrase-pitch à une liste de chapitres complète, avec personnages interviewés, lieux décrits et idées épinglées, sans quitter l'app ni perdre de données.

9. Conventions de développement
Chaque fonctionnalité = une branche + tests Pest (feature) ; parcours critiques couverts par Dusk.
Composants Livewire petits et ciblés ; logique métier dans Services/.
Textes de l'interface en français, centralisés dans lang/fr/ (bilinguisme possible plus tard).
Cocher les cases de ce fichier au fur et à mesure.
10. Décisions à trancher
 Éditeur minimal par scène dès le lot 1 ?
 Format projet : un fichier .flocon par roman (recommandé) ou base unique ?
 Plateformes cibles : Windows seul, ou aussi macOS / Linux (signature de code macOS payante) ?
 Interface : français seul, ou bilingue dès le départ ?
