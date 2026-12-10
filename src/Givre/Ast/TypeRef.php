<?php

declare(strict_types=1);

namespace Givre\Ast;

/** Le type d'un champ tel qu'écrit : `texte(lignes: 3..6)`. Sa validité est vérifiée par le Checker. */
final readonly class TypeRef
{
    /**
     * @param  list<Argument>  $arguments
     */
    public function __construct(
        public Identifier $name,
        public array $arguments,
    ) {}

    public function toSource(): string
    {
        if ($this->arguments === []) {
            return $this->name->name;
        }

        return sprintf('%s(%s)', $this->name->name, implode(', ', array_map(
            fn (Argument $argument): string => $argument->toSource(),
            $this->arguments,
        )));
    }
}
