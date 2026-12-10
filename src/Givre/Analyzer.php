<?php

declare(strict_types=1);

namespace Givre;

/**
 * Point d'entrée de l'analyse : analyse lexicale, syntaxique, puis vérification.
 * Ne lève pas d'exception : toute erreur devient un Diagnostic.
 */
final class Analyzer
{
    public function analyze(string $source): Analysis
    {
        try {
            $program = Parser::parseSource($source);
        } catch (SyntaxError $error) {
            return new Analysis(null, [new Diagnostic(Diagnostic::SYNTAX, $error->getMessage(), $error->span)]);
        }

        return new Analysis($program, (new Checker)->check($program));
    }
}
