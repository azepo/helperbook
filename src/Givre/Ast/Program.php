<?php

declare(strict_types=1);

namespace Givre\Ast;

/** Racine de l'arbre : un fichier Givre. */
final readonly class Program
{
    /**
     * @param  list<Declaration>  $declarations  Dans l'ordre du fichier.
     */
    public function __construct(
        public array $declarations,
    ) {}

    /** @return list<Declaration> */
    public function iterations(): array
    {
        return $this->ofKind(DeclarationKind::Iteration);
    }

    /** @return list<Declaration> */
    public function sheets(): array
    {
        return $this->ofKind(DeclarationKind::Sheet);
    }

    /** @return list<Declaration> */
    private function ofKind(DeclarationKind $kind): array
    {
        return array_values(array_filter(
            $this->declarations,
            fn (Declaration $declaration): bool => $declaration->kind === $kind,
        ));
    }
}
