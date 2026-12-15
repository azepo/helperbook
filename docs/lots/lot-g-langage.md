# Lot G — Langage Givre

**Objectif** : décrire HelperBook en Givre et générer le code Laravel correspondant. Voir [conception](../langage/conception.md) et [D-13](../decisions.md).
**Principe** : le langage ne grandit que quand un écran de HelperBook en a besoin.

---

### G-01 · Conception et premier analyseur  `M`
- [x] **But** : un fichier `.givre` décrit les itérations 1 et 2 et les fiches personnage et lieu, et ses erreurs sont signalées clairement.
- **Tâches** : document de conception ; `givre/helperbook.givre` ; analyseur lexical, analyseur syntaxique, arbre syntaxique, vérificateur (G001 à G012) ; commande `php artisan givre:check [--arbre]`.
- **Accepté si** : `givre:check` passe sur `helperbook.givre` ; chaque erreur affiche fichier, ligne, colonne, code et un repère sous la position.
- **Tests** : `tests/Unit/Givre/` (une entrée par erreur, avec sa position), `tests/Feature/GivreCheckCommandTest.php`.
- **Dépend de** : —

### G-02 · Coloration syntaxique dans VS Code  `S`
- [x] **But** : lire et écrire du Givre confortablement.
- **Tâches** : grammaire TextMate (mots-clés, chaînes, commentaires, nombres, types connus) ; extension locale dans `tools/vscode-givre/` ; association de l'extension `.givre`.
- **Accepté si** : `helperbook.givre` s'affiche coloré dans VS Code.
- **Fait** : grammaire vérifiée avec `vscode-textmate` (le moteur de VS Code) sur `helperbook.givre` et sur les cas limites (échappements, chaîne non fermée, type inconnu, nom commençant par un mot-clé). Installation : [README de l'extension](../../tools/vscode-givre/README.md).
- **Dépend de** : G-01

### G-03 · Générateur : données des itérations et des fiches  `M`
- [ ] **But** : la structure des données découle du fichier Givre.
- **Tâches** : trancher les questions ouvertes de la conception (§ 9) ; générer migrations et modèles des fiches ; générer la description des itérations (champs, ordre, `DEPENDS_ON`) ; commande `givre:build` ; en-tête « fichier généré, ne pas modifier » ; migrations incrémentales.
- **Accepté si** : ajouter un champ dans une fiche produit une nouvelle migration, sans toucher aux précédentes.
- **Dépend de** : G-01, L0-04 (connexion `project`)

### G-04 · Générateur : écrans  `M`
- [ ] **But** : les écrans « Résumé », « Début, milieu, fin », « Personnage » et « Lieu » sont générés.
- **Tâches** : composants Livewire et vues Blade ; zones de texte dimensionnées par `lines:` ; listes déroulantes pour `choice` ; itération 2 affichée à côté de l'itération 1 qu'elle développe.
- **Accepté si** : les quatre écrans s'ouvrent dans la fenêtre NativePHP et enregistrent la saisie.
- **Dépend de** : G-03, L0-08, L0-09

### G-05 · Générateur : textes d'interface  `S`
- [ ] **But** : libellés et consignes dans `lang/fr/`, comme le reste de l'application.
- **Tâches** : générer `lang/fr/givre.php`.
- **Dépend de** : G-04
