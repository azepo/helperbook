<?php

declare(strict_types=1);

namespace App\Planning;

/** Une décision de `docs/decisions.md`. */
final readonly class Decision
{
    /**
     * @param  bool  $decided  Vrai si elle figure dans « Décisions prises », faux si elle est « à trancher ».
     */
    public function __construct(
        public string $id,
        public string $title,
        public bool $decided,
    ) {}
}
