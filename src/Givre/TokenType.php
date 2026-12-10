<?php

declare(strict_types=1);

namespace Givre;

enum TokenType
{
    // Mots-clés
    case Iteration;
    case Sheet;
    case Field;
    case Instruction;
    case Develops;
    case Required;

    // Valeurs
    case Identifier;
    case String;
    case Integer;

    // Symboles
    case LeftBrace;
    case RightBrace;
    case LeftParen;
    case RightParen;
    case Colon;
    case Comma;
    case DotDot;

    case End;

    public function isKeyword(): bool
    {
        return match ($this) {
            self::Iteration, self::Sheet, self::Field, self::Instruction, self::Develops, self::Required => true,
            default => false,
        };
    }
}
