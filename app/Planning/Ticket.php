<?php

declare(strict_types=1);

namespace App\Planning;

/** Un ticket lu dans un fichier de lot (`### L0-04 · Titre  `M``). */
final readonly class Ticket
{
    /**
     * @param  string|null  $size  `S` (½ journée) ou `M` (1 journée).
     * @param  string  $file  Fichier du lot, relatif au dossier de documentation.
     * @param  int  $line  Ligne du titre du ticket.
     */
    public function __construct(
        public string $id,
        public string $lotId,
        public string $title,
        public ?string $size,
        public bool $done,
        public ?string $goal,
        public ?string $acceptance,
        public References $references,
        public string $file,
        public int $line,
    ) {}

    /** Durée estimée en jours. */
    public function days(): float
    {
        return $this->size === 'S' ? 0.5 : 1.0;
    }
}
