<?php

declare(strict_types=1);

namespace Givre\Ast;

use Givre\Span;

final readonly class Field
{
    /**
     * @param  list<Span>  $required  Position de chaque « required » écrit (plus d'un est une erreur, G012).
     */
    public function __construct(
        public Identifier $name,
        public ?string $label,
        public TypeRef $type,
        public array $required,
        public Span $span,
    ) {}

    public function isRequired(): bool
    {
        return $this->required !== [];
    }
}
