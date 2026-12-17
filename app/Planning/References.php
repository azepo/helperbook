<?php

declare(strict_types=1);

namespace App\Planning;

/** Tickets, lots et décisions cités dans une ligne « Dépend de » ou « Décision ». */
final readonly class References
{
    private const TICKET = '/\b(?:L\d+(?:\.\d+)?|G)-\d+\b/u';

    private const LOT_ID = '(?:\d+(?:\.\d+)?|G)(?![-\w.])';

    private const DECISION = '/\bD-\d+\b/u';

    /**
     * @param  list<string>  $tickets  Identifiants de tickets (L0-04, G-03…).
     * @param  list<string>  $lots  Identifiants de lots (0, 1.2, G…).
     * @param  list<string>  $decisions  Identifiants de décisions (D-03…).
     */
    public function __construct(
        public array $tickets = [],
        public array $lots = [],
        public array $decisions = [],
    ) {}

    /**
     * Lit les références d'un texte déjà débarrassé du Markdown.
     *
     * Les tickets et les lots ne sont cherchés qu'avant le premier « · » ou la première fin de phrase :
     * la suite est un commentaire (« Si le lot 1.5 n'est pas encore fait… »). Les décisions sont cherchées partout.
     */
    public static function parse(string $text): self
    {
        $head = rtrim(preg_split('/\s·\s|\.\s/u', $text, 2)[0], '. ');

        preg_match_all(self::TICKET, $head, $tickets);
        preg_match_all('/\blots?\s+('.self::LOT_ID.'(?:\s*(?:,|et)\s*'.self::LOT_ID.')*)/u', $head, $lotGroups);
        preg_match_all(self::DECISION, $text, $decisions);

        $lots = [];
        foreach ($lotGroups[1] as $group) {
            foreach (preg_split('/\s*(?:,|et)\s*/u', $group) as $lot) {
                $lots[] = $lot;
            }
        }

        return new self(
            array_values(array_unique($tickets[0])),
            array_values(array_unique($lots)),
            array_values(array_unique($decisions[0])),
        );
    }

    public function merge(self $other): self
    {
        return new self(
            array_values(array_unique([...$this->tickets, ...$other->tickets])),
            array_values(array_unique([...$this->lots, ...$other->lots])),
            array_values(array_unique([...$this->decisions, ...$other->decisions])),
        );
    }
}
