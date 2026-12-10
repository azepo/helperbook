<?php

declare(strict_types=1);

namespace Givre;

/** Une erreur trouvée dans un fichier Givre. Codes : voir docs/langage/conception.md § 7. */
final readonly class Diagnostic
{
    /** Code des erreurs de syntaxe (lexicales ou syntaxiques). */
    public const SYNTAX = 'G000';

    public function __construct(
        public string $code,
        public string $message,
        public Span $span,
    ) {}
}
