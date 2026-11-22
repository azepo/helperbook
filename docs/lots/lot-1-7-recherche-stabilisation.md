# Lot 1.7 — Recherche globale, stabilisation, installateur

**Objectif** : rendre le lot 1 utilisable au quotidien et l'installer sur une machine qui n'a jamais vu PHP.
**Jalon** : M2 — Concevoir le roman (voir [plan.md](../../plan.md#4-jalons)).
**Estimation** : 7 tickets, environ 1 semaine.

---

### L1.7-01 · Index plein texte FTS5  `M`
- [ ] **But** : indexer tout le contenu du roman.
- **Tâches** : migration de la table virtuelle `search_index` (FTS5, tokenizer `unicode61 remove_diacritics 2` pour ignorer les accents) ; `SearchIndexer` ; observers sur Character, Location, Scene, Chapter, Note, Interview, SnowflakeStep ; commande « Reconstruire l'index » (menu Outils).
- **Accepté si** : chercher « eleve » trouve « élève ».
- **Tests** : Feature d'indexation et de suppression.
- **Dépend de** : lot 1.6

### L1.7-02 · Palette de recherche Ctrl+K  `M`
- [ ] **But** : tout retrouver au clavier.
- **Tâches** : `Layout/CommandPalette` : résultats groupés par type avec extrait surligné (`snippet()`) ; navigation flèches + Entrée ; commandes rapides (« Nouvelle note », « Aller à l'étape 4 »…).
- **Dépend de** : L1.7-01

### L1.7-03 · Données de démonstration  `S`
- [ ] **But** : tester et présenter l'app avec un vrai roman.
- **Tâches** : seeder « roman exemple » complet (étapes 1–9, 6 personnages, 2 interviews, 10 lieux, 40 scènes, 15 chapitres, 30 notes) ; menu Aide > « Ouvrir le roman exemple ».
- **Dépend de** : lot 1.6

### L1.7-04 · Performances  `S`
- [ ] **But** : rester fluide sur un gros roman.
- **Tâches** : mesurer avec le roman exemple multiplié par 5 ; corriger les requêtes N+1 (`Model::preventLazyLoading()` en dev) ; index SQLite manquants ; mode WAL.
- **Accepté si** : aucune vue ne dépasse 300 ms côté serveur.
- **Dépend de** : L1.7-03

### L1.7-05 · Recette du jalon M2  `M`
- [ ] **But** : vérifier la promesse du lot 1 de bout en bout.
- **Tâches** : test Dusk « de la phrase au chapitrage » ; liste de contrôle manuelle des comportements natifs (menus, Ctrl+Shift+N app en arrière-plan, notifications, dialogues, fermeture pendant une saisie) ; **une vraie séance d'écriture** d'une heure par l'auteur, avec une liste des irritants.
- **Dépend de** : L1.7-02

### L1.7-06 · Build et installateur  `M`
- [ ] **But** : installer HelperBook sur un PC vierge.
- **Tâches** : icône, nom, version dans `config/nativephp.php` ; association de l'extension `.flocon` (double-clic ouvre le roman) ; `native:build win` (ou CI selon [D-11](../decisions.md)) ; test sur une machine ou VM Windows propre.
- **Dépend de** : L1.7-05 · **Décision** : [D-09](../decisions.md)

### L1.7-07 · Bilan et découpage du lot 2  `S`
- [ ] **But** : appliquer la [planification glissante](../methode.md#5-planification-glissante).
- **Tâches** : trier les irritants de L1.7-05 (corriger maintenant / backlog) ; trancher [D-08](../decisions.md) ; découper le [lot 2](lot-2-ecrire.md) en tickets au même format.
- **Dépend de** : L1.7-05
