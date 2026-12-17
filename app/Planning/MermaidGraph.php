<?php

declare(strict_types=1);

namespace App\Planning;

/**
 * Graphe des dépendances au format Markdown + Mermaid, lisible sans distinguer les couleurs.
 *
 * L'état de chaque ticket est écrit en toutes lettres dans sa case, puis répété par le contour
 * (épais, fin, pointillé) et la clarté du fond. Les tickets Givre ont une forme à eux, ce qui
 * permet de les placer à côté des tickets du logiciel dont ils dépendent, sans cadre par lot.
 */
final class MermaidGraph
{
    private const TITLE_WIDTH = 38;

    private const LEGEND = <<<'MD'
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
        MD;

    private const STYLE = [
        'classDef done fill:#f2f2f2,stroke:#8a8a8a,stroke-width:1px,stroke-dasharray:6 4,color:#555555',
        'classDef blocked fill:#ffffff,stroke:#555555,stroke-width:1px,color:#1a1a1a',
        'classDef ready fill:#ffffff,stroke:#000000,stroke-width:4px,color:#000000',
        'classDef progress fill:#0b3d66,stroke:#000000,stroke-width:4px,color:#ffffff',
        'classDef lot fill:#ffffff,stroke:#555555,stroke-width:2px,color:#1a1a1a',
    ];

    /** Pas de thème imposé : les flèches prennent la couleur du thème de l'aperçu (claire en mode sombre). */
    private const INIT = '%%{init: {"themeVariables": {"fontSize": "16px"}, '
        .'"flowchart": {"nodeSpacing": 30, "rankSpacing": 50, "wrappingWidth": 260}}}%%';

    public function __construct(private readonly Plan $plan) {}

    /**
     * @param  list<Lot>  $lots  Lots dont tous les tickets sont dessinés ; leurs prérequis venus d'autres lots sont ajoutés.
     * @param  bool  $remainingOnly  Ne pas dessiner les tickets faits.
     */
    public function render(array $lots, bool $remainingOnly = false): string
    {
        $nodes = [];
        foreach ($lots as $lot) {
            foreach ($lot->tickets as $ticket) {
                if (! $remainingOnly || ! $ticket->done) {
                    $nodes[$this->nodeId($ticket)] = $ticket;
                }
            }
        }

        $edges = [];
        foreach ($nodes as $id => $ticket) {
            foreach ($this->plan->prerequisites($ticket) as $prerequisite) {
                if ($remainingOnly && $this->plan->isComplete($prerequisite)) {
                    continue;
                }
                $nodes[$this->nodeId($prerequisite)] ??= $prerequisite;
                $edges[] = [$this->nodeId($prerequisite), $id];
            }
        }

        $shownLots = array_map(fn (Lot $lot): string => $lot->id, $lots);
        $lines = [self::INIT, 'flowchart TB'];
        foreach ($nodes as $id => $item) {
            $lines[] = '    '.$this->node($id, $item, $shownLots);
        }
        foreach ($this->withoutRedundantEdges($edges) as [$from, $to]) {
            $crossesLanes = $this->plan->isLanguage($nodes[$from]) !== $this->plan->isLanguage($nodes[$to]);
            $lines[] = sprintf('    %s %s %s', $from, $crossesLanes ? '==>' : '-->', $to);
        }
        foreach (self::STYLE as $style) {
            $lines[] = '    '.$style;
        }

        $names = implode(' et ', array_map(fn (Lot $lot): string => $lot->id, $lots));

        return implode("\n", [
            sprintf('## Dépendances · lot%s %s%s', count($lots) > 1 ? 's' : '', $names, $remainingOnly ? ' (reste à faire)' : ''),
            '',
            '> Généré par `php artisan plan:status --mermaid` à partir de `docs/lots/` : ne pas modifier à la main.',
            '',
            self::LEGEND,
            '',
            '```mermaid',
            ...$lines,
            '```',
            '',
        ]);
    }

    /** @param  list<string>  $shownLots */
    private function node(string $id, Ticket|Lot $item, array $shownLots): string
    {
        if ($item instanceof Lot) {
            $complete = $this->plan->isComplete($item);

            return sprintf(
                '%s(["<b>Lot %s</b><br/>%s<br/>%s"]):::lot',
                $id,
                $item->id,
                $this->text($this->shorten($item->title)),
                $item->isSplit()
                    ? sprintf('%d/%d faits · %s', $this->plan->doneCount($item), count($item->tickets), $complete ? '✓ TERMINÉ' : '✗ PAS TERMINÉ')
                    : '✗ NON DÉCOUPÉ',
            );
        }

        $state = $this->plan->state($item);
        $label = sprintf(
            '<b>%s</b>%s<br/>%s<br/>%s %s',
            $item->id,
            in_array($item->lotId, $shownLots, true) ? '' : ' · lot '.$item->lotId,
            $this->text($this->shorten($item->title)),
            $state->symbol(),
            mb_strtoupper($state->label()),
        );

        return $this->plan->isLanguage($item)
            ? sprintf('%s[["%s"]]:::%s', $id, $label, $state->mermaidClass())
            : sprintf('%s["%s"]:::%s', $id, $label, $state->mermaidClass());
    }

    /**
     * Retire les flèches a → b quand b est déjà atteint depuis a par un autre chemin.
     *
     * @param  list<array{string, string}>  $edges
     * @return list<array{string, string}>
     */
    private function withoutRedundantEdges(array $edges): array
    {
        $edges = array_values(array_unique($edges, SORT_REGULAR));
        $next = [];
        foreach ($edges as [$from, $to]) {
            $next[$from][] = $to;
        }

        return array_values(array_filter($edges, function (array $edge) use ($next): bool {
            [$from, $to] = $edge;
            $stack = array_values(array_filter($next[$from] ?? [], fn (string $node): bool => $node !== $to));
            $seen = [];

            while ($stack !== []) {
                $node = array_pop($stack);
                if ($node === $to) {
                    return false;
                }
                if (! isset($seen[$node])) {
                    $seen[$node] = true;
                    array_push($stack, ...($next[$node] ?? []));
                }
            }

            return true;
        }));
    }

    private function nodeId(Ticket|Lot $item): string
    {
        return $item instanceof Lot
            ? 'lot_'.str_replace('.', '_', $item->id)
            : (string) preg_replace('/\W/', '_', $item->id);
    }

    private function shorten(string $text): string
    {
        return mb_strlen($text) > self::TITLE_WIDTH ? rtrim(mb_substr($text, 0, self::TITLE_WIDTH - 1)).'…' : $text;
    }

    /** Échappe le texte pour un libellé Mermaid entre guillemets. */
    private function text(string $text): string
    {
        return str_replace(['#', '"', '<', '>'], ['#35;', '#quot;', '#lt;', '#gt;'], $text);
    }
}
