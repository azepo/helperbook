# Lot 3 — Produire

> **Découpage grossier.** Découpé en tickets pendant le lot 2.

**Objectif** : sortir le manuscrit de l'app et protéger ses versions.
**Estimation** : 3 semaines.

## Capacités attendues

1. **Compilation** : choisir ce qui est inclus (chapitres, scènes avec un statut minimal), séparateurs de scènes, titres de chapitres numérotés ou non, page de titre.
2. **Exports** :
   - **Markdown** (le plus simple, à faire en premier : valide la chaîne de compilation) ;
   - **DOCX** au format manuscrit standard (PhpWord) ;
   - **PDF** (via le moteur d'impression de Chromium, disponible grâce à Electron, ou Dompdf) ;
   - **EPUB** (génération du zip EPUB 3 à la main ou via une bibliothèque).
3. **Export des documents de travail** : bible des personnages, synopsis, liste des scènes (DOCX/PDF).
4. **Snapshots de versions** : instantané nommé d'une scène ou du roman entier ; comparaison de deux versions (diff mot à mot) ; restauration.

## Dépendances

- [D-06](../decisions.md) : le format JSON ProseMirror rend la conversion vers DOCX/EPUB plus fiable qu'un HTML libre.
- Dialogue natif *Enregistrer sous* (L0-03).
