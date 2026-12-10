<?php

declare(strict_types=1);

namespace Givre\Ast;

use Givre\Span;

/** Argument d'un type : nommé (`lignes: 3..6`) ou positionnel (`principal`). */
final readonly class Argument
{
    public function __construct(
        public ?Identifier $name,
        public Value $value,
        public Span $span,
    ) {}

    public function toSource(): string
    {
        return $this->name === null
            ? $this->value->toSource()
            : sprintf('%s: %s', $this->name->name, $this->value->toSource());
    }
}
