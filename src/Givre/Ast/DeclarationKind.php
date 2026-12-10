<?php

declare(strict_types=1);

namespace Givre\Ast;

enum DeclarationKind
{
    case Iteration;
    case Sheet;

    /** Mot-clé Givre correspondant. */
    public function keyword(): string
    {
        return match ($this) {
            self::Iteration => 'iteration',
            self::Sheet => 'fiche',
        };
    }

    /** Nom avec article, pour les messages : « l'itération », « la fiche ». */
    public function describe(): string
    {
        return match ($this) {
            self::Iteration => "l'itération",
            self::Sheet => 'la fiche',
        };
    }
}
