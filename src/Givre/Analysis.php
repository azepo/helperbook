<?php

declare(strict_types=1);

namespace Givre;

use Givre\Ast\Program;

/** Résultat de l'analyse d'un fichier Givre. */
final readonly class Analysis
{
    /**
     * @param  Program|null  $program  Null si le fichier a une erreur de syntaxe.
     * @param  list<Diagnostic>  $diagnostics
     */
    public function __construct(
        public ?Program $program,
        public array $diagnostics,
    ) {}

    public function isValid(): bool
    {
        return $this->program !== null && $this->diagnostics === [];
    }
}
