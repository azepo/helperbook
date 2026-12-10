<?php

declare(strict_types=1);

namespace Givre;

/**
 * Position dans un fichier source : ligne et colonne, comptées à partir de 1.
 * La colonne compte des caractères (UTF-8), pas des octets.
 */
final readonly class Span
{
    public function __construct(
        public int $line,
        public int $column,
    ) {}
}
