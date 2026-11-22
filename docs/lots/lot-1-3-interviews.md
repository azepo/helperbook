# Lot 1.3 — Interviews de personnages

**Objectif** : faire parler ses personnages pour les découvrir, à l'aide de questionnaires modifiables.
**Estimation** : 8 tickets, environ 1 semaine.

---

### L1.3-01 · Modèles d'interview  `S`
- [ ] **But** : stocker modèles, questions, interviews et réponses.
- **Tâches** : migrations et modèles `InterviewTemplate`, `InterviewQuestion`, `Interview`, `InterviewAnswer` ([modèle de données](../modele-de-donnees.md)).
- **Dépend de** : lot 1.2

### L1.3-02 · Modèles fournis (seeder)  `S`
- [ ] **But** : démarrer avec de bons questionnaires.
- **Tâches** : `InterviewTemplatesSeeder` lancé à la création du roman, contenu dans `lang/fr/interviews.php` :
  - **Première rencontre** : « Comment vous présenteriez-vous à un inconnu ? », « Qu'est-ce qui vous met en colère ? »…
  - **Passé** : « Quel est votre plus ancien souvenir ? », « De quoi avez-vous honte ? »…
  - **Désirs et peurs** : « Que voulez-vous plus que tout ? », « Que feriez-vous pour l'obtenir ? »…
  - **Face au conflit** : « Que pensez-vous de {antagoniste} ? »…
  - **Questionnaire de Proust**.
  - 8 à 15 questions par modèle.
- **Accepté si** : un nouveau roman contient les 5 modèles marqués `is_builtin`.
- **Dépend de** : L1.3-01

### L1.3-03 · Variables dans les questions  `S`
- [ ] **But** : des questions qui citent les autres personnages.
- **Tâches** : remplacer `{antagoniste}`, `{protagoniste}`, `{nom}` au lancement de l'interview ; si le rôle est absent, laisser un libellé neutre (« votre adversaire »).
- **Tests** : Unit.
- **Dépend de** : L1.3-02

### L1.3-04 · Séance d'interview  `M`
- [ ] **But** : mener une interview comme une conversation.
- **Tâches** : `Interviews/Session` : choisir un modèle ou partir de zéro, titre, moment de l'histoire (début / milieu / fin / autre) ; affichage en bulles (question de l'auteur à gauche, réponse dans la voix du personnage à droite, avec son portrait) ; autosave par réponse ; questions copiées dans `interview_answers` au lancement.
- **Accepté si** : modifier ensuite le modèle ne change pas une interview déjà commencée.
- **Dépend de** : L1.3-03

### L1.3-05 · Questions libres en cours d'interview  `S`
- [ ] **But** : rebondir sur une réponse.
- **Tâches** : « Ajouter une question » à n'importe quel endroit ; réordonner ; supprimer une question sans réponse.
- **Dépend de** : L1.3-04

### L1.3-06 · Onglet Interviews de la fiche  `S`
- [ ] **But** : retrouver les interviews d'un personnage.
- **Tâches** : liste dans la fiche personnage (titre, modèle, moment, nombre de réponses) ; comparer deux interviews côte à côte (ex. le personnage au début et à la fin : visualise l'arc).
- **Dépend de** : L1.3-04

### L1.3-07 · Éditeur de modèles et banque de questions  `M`
- [ ] **But** : adapter les questionnaires.
- **Tâches** : `Interviews/TemplateEditor` : créer, dupliquer, renommer un modèle, ajouter/réordonner des questions (les modèles fournis peuvent être modifiés et « réinitialisés ») ; `QuestionBank` : questions sans modèle, réutilisables par glisser-déposer dans un modèle ou dans une séance.
- **Dépend de** : L1.3-05

### L1.3-08 · Épingler une réponse  `S`
- [ ] **But** : transformer une réponse marquante en note.
- **Tâches** : bouton « épingle » sur une réponse → crée une note liée au personnage avec la question en titre et la réponse en texte.
- **Accepté si** : la note apparaît dans le tableau de liège et sur la fiche du personnage.
- **Dépend de** : L1.3-04, **L1.5-03** (modèle Note). Si le lot 1.5 n'est pas encore fait, reporter ce ticket à la fin du lot 1.5.
