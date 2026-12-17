# Lot 1.5 — Notes, épingles et capture rapide

**Objectif** : ne jamais perdre une idée, et la retrouver là où elle sert.
**Estimation** : 10 tickets, environ 1,5 semaine.
**Décision à trancher avant de commencer** : [D-06](../decisions.md), format du texte riche.

---

### L1.5-01 · Étiquettes  `S`
- [ ] **But** : classer les notes par thème (#intrigue, #dialogue, #à-vérifier…).
- **Tâches** : migrations `tags` / `taggables` ; trait `HasTags` réutilisable (scènes au lot 2) ; composant de saisie d'étiquettes avec autocomplétion et création à la volée.
- **Dépend de** : lot 0

### L1.5-02 · Composant texte riche (TipTap)  `M`
- [ ] **But** : un éditeur riche unique, réutilisé partout (notes, puis scènes au lot 2).
- **Tâches** : TipTap embarqué via Vite ; composant Alpine `x-rich-text` lié à `wire:model` avec debounce ; barre minimale (gras, italique, listes, titre) ; stockage selon D-06 ; extraction du texte brut (recherche, compteur).
- **Accepté si** : coller du texte depuis Word ne casse pas la mise en page ; annuler/rétablir fonctionne.
- **Dépend de** : lot 0 · **Décision** : [D-06](../decisions.md)

### L1.5-03 · Modèle `Note` et liens polymorphes  `S`
- [ ] **But** : une note peut être rattachée à n'importe quelle entité.
- **Tâches** : migrations `notes` et `notables` ; enum `NoteStatus` (idée / retenue / utilisée / abandonnée) ; trait `HasNotes` pour Character, Location, Scene, Chapter, SnowflakeStep ; une note « utilisée » doit être liée à au moins une scène (validation, active après le lot 1.6).
- **Dépend de** : L1.5-01

### L1.5-04 · Carte de note et édition  `S`
- [ ] **But** : afficher et modifier une note.
- **Tâches** : composant `NoteCard` (couleur, titre, extrait, étiquettes, entités liées, statut) ; édition en fenêtre modale avec `x-rich-text` ; choix de couleur parmi 8.
- **Dépend de** : L1.5-02, L1.5-03

### L1.5-05 · Tableau de liège  `M`
- [ ] **But** : vue d'ensemble des idées.
- **Tâches** : `Notes/Board` en grille ; glisser-déposer pour réordonner (SortableJS, un seul appel pour enregistrer l'ordre) ; création rapide ; changement de statut depuis la carte.
- **Dépend de** : L1.5-04

### L1.5-06 · Filtres du tableau  `S`
- [ ] **But** : retrouver les notes utiles.
- **Tâches** : filtres combinables par étiquette, couleur, statut, entité liée, épinglée ; filtres reflétés dans l'URL (retour arrière possible) ; réordonnancement désactivé quand un filtre est actif.
- **Dépend de** : L1.5-05

### L1.5-07 · Épinglage global  `S`
- [ ] **But** : garder quelques notes toujours sous les yeux.
- **Tâches** : `Notes/PinnedPanel` dans le panneau droit ; bouton épingle sur chaque carte ; ordre des épinglées indépendant.
- **Dépend de** : L1.5-04, L0-08

### L1.5-08 · Épinglage contextuel  `M`
- [ ] **But** : voir les notes liées à ce que l'on est en train de regarder.
- **Tâches** : chaque page (fiche personnage, lieu, scène, chapitre, étape du Flocon) déclare son « contexte » au panneau droit ; le panneau affiche, sous les épinglées globales, les notes liées à ce contexte ; « Nouvelle note ici » crée une note déjà liée.
- **Accepté si** : sur la fiche d'Emma, le panneau montre les notes liées à Emma et seulement elles.
- **Dépend de** : L1.5-07

### L1.5-09 · Capture rapide (Ctrl+Shift+N)  `M`
- [ ] **But** : noter une idée en deux secondes, même dans une autre application.
- **Tâches** : à partir du spike L0-12 ; fenêtre `Notes/QuickCapture` : un champ texte, étiquettes facultatives, Entrée = enregistrer et fermer, Échap = annuler ; la note est créée dans le roman ouvert (statut « idée ») ; si aucun roman n'est ouvert, elle est ajoutée au **dernier roman ouvert**, avec un message qui le précise.
- **Accepté si** : depuis le navigateur, Ctrl+Shift+N → saisie → Entrée : la note est sur le tableau.
- **Dépend de** : L1.5-03, L0-12

### L1.5-10 · Mentions @  `M`
- [ ] **But** : relier une note à un personnage, un lieu ou une scène en tapant son nom.
- **Tâches** : extension TipTap *Mention* avec suggestions (personnages, lieux, scènes) ; table `mentions` mise à jour à l'enregistrement ; clic sur une mention → ouvre la fiche ; section « Mentionné dans » sur les fiches ; une mention renommée suit le nouveau nom.
- **Dépend de** : L1.5-02, lots 1.2 et 1.4
