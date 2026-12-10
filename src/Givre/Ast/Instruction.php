<?php

declare(strict_types=1);

namespace Givre\Ast;

use Givre\Span;

/** La consigne affichée à l'auteur en haut d'un écran. */
final readonly class Instruction
{
    public function __construct(
        public string $text,
        public Span $span,
    ) {}
}
