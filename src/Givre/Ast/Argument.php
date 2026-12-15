<?php

declare(strict_types=1);

namespace Givre\Ast;

use Givre\Span;

/**
 * Argument d'un type : nommé (`lines: 3..6`) ou positionnel (`main`).
 * Une option de `choice` peut porter un libellé : `main "Principal"`.
 */
final readonly class Argument
{
    public function __construct(
        public ?Identifier $name,
        public Value $value,
        public Span $span,
        public ?string $label = null,
        public ?Span $labelSpan = null,
    ) {}

    public function toSource(): string
    {
        $source = $this->name === null
            ? $this->value->toSource()
            : sprintf('%s: %s', $this->name->name, $this->value->toSource());

        return $this->label === null ? $source : $source.' '.StringValue::quote($this->label);
    }
}
