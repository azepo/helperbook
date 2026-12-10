<?php

declare(strict_types=1);

namespace Givre;

use RuntimeException;

/**
 * Erreur levée par l'analyseur lexical ou syntaxique.
 * L'analyse s'arrête à la première erreur de syntaxe.
 */
final class SyntaxError extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly Span $span,
    ) {
        parent::__construct($message);
    }
}
