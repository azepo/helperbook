<?php

declare(strict_types=1);

namespace App\Planning;

/** Un fichier de `docs/lots/`. */
final readonly class Lot
{
    /**
     * @param  string|null  $milestone  Jalon atteint à la fin du lot (M0, MG…).
     * @param  string|null  $reviewNote  Contenu de la ligne « Statut » quand le lot est à revoir.
     * @param  References  $references  Dépendances et décisions de tout le lot, valables pour chacun de ses tickets.
     * @param  list<Ticket>  $tickets  Vide si le lot n'est pas encore découpé.
     */
    public function __construct(
        public string $id,
        public string $title,
        public ?string $objective,
        public ?string $milestone,
        public ?string $reviewNote,
        public References $references,
        public array $tickets,
        public string $file,
    ) {}

    /** Le lot G construit le langage Givre ; les autres, le logiciel. */
    public function isLanguage(): bool
    {
        return $this->id === 'G';
    }

    public function isSplit(): bool
    {
        return $this->tickets !== [];
    }
}
