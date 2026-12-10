<?php

declare(strict_types=1);

namespace Givre\Ast;

use Givre\Span;

/** Une itération ou une fiche. */
final readonly class Declaration
{
    /**
     * @param  list<Instruction>  $instructions  Au plus une, vérifié par le Checker (G003).
     * @param  list<Field>  $fields
     */
    public function __construct(
        public DeclarationKind $kind,
        public Identifier $name,
        public ?string $label,
        public ?Identifier $develops,
        public array $instructions,
        public array $fields,
        public Span $span,
    ) {}

    public function isIteration(): bool
    {
        return $this->kind === DeclarationKind::Iteration;
    }
}
