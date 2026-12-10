<?php

declare(strict_types=1);

namespace Givre\Ast;

use Givre\Span;

/** Un nom, avec sa position pour les messages d'erreur. */
final readonly class Identifier
{
    public function __construct(
        public string $name,
        public Span $span,
    ) {}

    /** Clé de comparaison : les noms ne distinguent pas majuscules et minuscules. */
    public function key(): string
    {
        return strtolower($this->name);
    }
}
