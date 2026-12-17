## Dépendances · lots 0 et G

> Généré par `php artisan plan:status --mermaid` à partir de `docs/lots/` : ne pas modifier à la main.

L'état est **écrit dans chaque case** ; le contour et le fond le répètent, sans recours à la couleur.

| Case | Signifie |
|---|---|
| contour **épais**, fond blanc, « ○ FAISABLE » | toutes ses dépendances sont faites : on peut le commencer |
| fond **foncé**, texte blanc, « ▶ EN COURS » | ticket de la branche git courante |
| contour **fin**, fond blanc, « ✗ BLOQUÉ » | attend au moins un autre ticket |
| contour **pointillé**, texte gris, « ✓ FAIT » | terminé |
| case avec **deux barres verticales** sur les côtés | ticket du langage Givre (lot G) |
| case **aux bouts arrondis** | un lot entier, dont dépendent des tickets |
| flèche **épaisse** | lien entre le logiciel et Givre |

Une flèche va du prérequis vers ce qu'il débloque. Une flèche qui se déduit des autres n'est pas dessinée.

```mermaid
%%{init: {"themeVariables": {"fontSize": "16px"}, "flowchart": {"nodeSpacing": 30, "rankSpacing": 50, "wrappingWidth": 260}}}%%
flowchart TB
    L0_01["<b>L0-01</b><br/>Spike : NativePHP tourne dans l'envir…<br/>✓ FAIT"]:::done
    L0_02["<b>L0-02</b><br/>Outillage front et qualité<br/>○ FAISABLE"]:::ready
    L0_03["<b>L0-03</b><br/>Couche d'abstraction native<br/>✗ BLOQUÉ"]:::blocked
    L0_04["<b>L0-04</b><br/>ProjectManager : créer et ouvrir un f…<br/>✗ BLOQUÉ"]:::blocked
    L0_05["<b>L0-05</b><br/>Base de l'application : réglages et r…<br/>✗ BLOQUÉ"]:::blocked
    L0_06["<b>L0-06</b><br/>Écran d'accueil<br/>✗ BLOQUÉ"]:::blocked
    L0_07["<b>L0-07</b><br/>Cycle de vie du roman ouvert<br/>✗ BLOQUÉ"]:::blocked
    L0_08["<b>L0-08</b><br/>Layout principal<br/>✗ BLOQUÉ"]:::blocked
    L0_09["<b>L0-09</b><br/>Convention d'autosave + indicateur «…<br/>✗ BLOQUÉ"]:::blocked
    L0_10["<b>L0-10</b><br/>Copies de secours<br/>✗ BLOQUÉ"]:::blocked
    L0_11["<b>L0-11</b><br/>Menus natifs<br/>✗ BLOQUÉ"]:::blocked
    L0_12["<b>L0-12</b><br/>Spike : raccourci global et seconde f…<br/>✗ BLOQUÉ"]:::blocked
    L0_13["<b>L0-13</b><br/>Enregistrer explicitement (Ctrl+S) et…<br/>✗ BLOQUÉ"]:::blocked
    L0_14["<b>L0-14</b><br/>Test de bout en bout du jalon M0<br/>✗ BLOQUÉ"]:::blocked
    G_01[["<b>G-01</b><br/>Conception et premier analyseur<br/>✓ FAIT"]]:::done
    G_02[["<b>G-02</b><br/>Coloration syntaxique dans VS Code<br/>✓ FAIT"]]:::done
    G_03[["<b>G-03</b><br/>Générateur : données des itérations e…<br/>✗ BLOQUÉ"]]:::blocked
    G_04[["<b>G-04</b><br/>Générateur : écrans<br/>✗ BLOQUÉ"]]:::blocked
    G_05[["<b>G-05</b><br/>Générateur : textes d'interface<br/>✗ BLOQUÉ"]]:::blocked
    L0_01 --> L0_02
    L0_02 --> L0_03
    L0_02 --> L0_04
    L0_04 --> L0_05
    L0_03 --> L0_06
    L0_05 --> L0_06
    L0_05 --> L0_07
    L0_07 --> L0_08
    L0_08 --> L0_09
    L0_07 --> L0_10
    L0_06 --> L0_11
    L0_08 --> L0_11
    L0_07 --> L0_12
    L0_09 --> L0_13
    L0_10 --> L0_13
    L0_13 --> L0_14
    G_01 --> G_02
    G_01 --> G_03
    L0_04 ==> G_03
    G_03 --> G_04
    L0_09 ==> G_04
    G_04 --> G_05
    classDef done fill:#f2f2f2,stroke:#8a8a8a,stroke-width:1px,stroke-dasharray:6 4,color:#555555
    classDef blocked fill:#ffffff,stroke:#555555,stroke-width:1px,color:#1a1a1a
    classDef ready fill:#ffffff,stroke:#000000,stroke-width:4px,color:#000000
    classDef progress fill:#0b3d66,stroke:#000000,stroke-width:4px,color:#ffffff
    classDef lot fill:#ffffff,stroke:#555555,stroke-width:2px,color:#1a1a1a
```
