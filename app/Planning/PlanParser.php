<?php

declare(strict_types=1);

namespace App\Planning;

/**
 * Lit les fichiers de lots et de décisions, au format décrit dans `docs/methode.md` § 2.
 *
 * En-tête de lot :     `# Lot 1.1 — Titre`, puis des lignes `**Objectif** : …`, `**Jalon** : …`,
 *                      `**Dépend de** : …`, `**Statut** : …`, `**Décision…** : …`
 * Ticket :             `### L1.1-03 · Titre  `M``, puis `- [ ] **But** : …`, `- **Dépend de** : …`
 */
final class PlanParser
{
    private const LOT_HEADING = '/^#\s+Lot\s+(\d+(?:\.\d+)?|G)\s+—\s+(.+?)\s*$/u';

    private const TICKET_HEADING = '/^###\s+(\S+)\s+·\s+(.+?)\s*$/u';

    private const FIELD = '/^\s*(?:-\s+(?:\[[ xX]\]\s+)?)?\*\*(.+?)\*\*\s*:\s*(.*)$/u';

    private const CHECKBOX = '/^\s*-\s+\[([ xX])\]/u';

    /** @param  string  $file  Chemin affiché, relatif au dossier de documentation. */
    public function parseLot(string $markdown, string $file): ?Lot
    {
        $lotId = null;
        $title = '';
        $preamble = [];
        $inPreamble = true;
        $tickets = [];
        $current = null;

        foreach (preg_split('/\R/u', $markdown) as $index => $line) {
            if ($lotId === null) {
                if (preg_match(self::LOT_HEADING, $line, $match)) {
                    [, $lotId, $title] = $match;
                }

                continue;
            }

            if (preg_match(self::TICKET_HEADING, $line, $match)) {
                $tickets[] = $current;
                $current = ['id' => $match[1], 'heading' => $match[2], 'line' => $index + 1, 'lines' => []];
                $inPreamble = false;

                continue;
            }

            if (preg_match('/^#{1,2}\s/u', $line) || trim($line) === '---') {
                $tickets[] = $current;
                $current = null;
                $inPreamble = $inPreamble && trim($line) === '---';

                continue;
            }

            if ($current !== null) {
                $current['lines'][] = $line;
            } elseif ($inPreamble && preg_match(self::FIELD, $line, $match)) {
                $preamble[] = [$match[1], $match[2]];
            }
        }
        $tickets[] = $current;

        if ($lotId === null) {
            return null;
        }

        return $this->buildLot($lotId, self::plain($title), $preamble, array_values(array_filter($tickets)), $file);
    }

    /** @return array<string, Decision> */
    public function parseDecisions(string $markdown): array
    {
        $decisions = [];
        $decided = false;

        foreach (preg_split('/\R/u', $markdown) as $line) {
            if (preg_match('/^##\s+(.+)$/u', $line, $match)) {
                $decided = str_contains(mb_strtolower($match[1]), 'prises');
            } elseif (preg_match('/^###\s+(D-\d+)\s+·\s+(.+?)\s*$/u', $line, $match)) {
                $title = preg_replace('/\s+—\s+.*$/u', '', self::plain($match[2]));
                $decisions[$match[1]] = new Decision($match[1], $title, $decided);
            }
        }

        return $decisions;
    }

    /** Retire le Markdown d'affichage : gras, code, liens (on garde leur texte). */
    public static function plain(string $text): string
    {
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $text);

        return trim(str_replace(['**', '`'], '', $text));
    }

    /**
     * @param  list<array{string, string}>  $preamble
     * @param  list<array{id: string, heading: string, line: int, lines: list<string>}>  $rawTickets
     */
    private function buildLot(string $lotId, string $title, array $preamble, array $rawTickets, string $file): Lot
    {
        $objective = null;
        $milestone = null;
        $reviewNote = null;
        $references = new References;

        foreach ($preamble as [$label, $value]) {
            $value = self::plain($value);

            match (true) {
                $label === 'Objectif' => $objective = $value,
                $label === 'Jalon' => $milestone = preg_match('/^(M\w*)/u', $value, $match) ? $match[1] : null,
                $label === 'Statut' => $reviewNote = $value,
                $label === 'Dépend de' => $references = $references->merge(References::parse($value)),
                str_starts_with($label, 'Décision') => $references = $references->merge(
                    new References(decisions: References::parse($value)->decisions),
                ),
                default => null,
            };
        }

        $tickets = array_map(fn (array $raw): Ticket => $this->buildTicket($raw, $lotId, $file), $rawTickets);

        return new Lot($lotId, $title, $objective, $milestone, $reviewNote, $references, $tickets, $file);
    }

    /** @param  array{id: string, heading: string, line: int, lines: list<string>}  $raw */
    private function buildTicket(array $raw, string $lotId, string $file): Ticket
    {
        $size = null;
        $title = $raw['heading'];
        if (preg_match('/^(.*?)\s+`([SM])`$/u', $title, $match)) {
            [, $title, $size] = $match;
        }

        $done = null;
        $fields = [];
        foreach ($raw['lines'] as $line) {
            if ($done === null && preg_match(self::CHECKBOX, $line, $match)) {
                $done = strtolower($match[1]) === 'x';
            }
            if (preg_match(self::FIELD, $line, $match)) {
                $fields[$match[1]] = self::plain($match[2]);
            }
        }

        return new Ticket(
            id: $raw['id'],
            lotId: $lotId,
            title: self::plain($title),
            size: $size,
            done: $done ?? false,
            goal: $fields['But'] ?? null,
            acceptance: $fields['Accepté si'] ?? null,
            references: References::parse($fields['Dépend de'] ?? ''),
            file: $file,
            line: $raw['line'],
        );
    }
}
