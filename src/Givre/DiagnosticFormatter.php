<?php

declare(strict_types=1);

namespace Givre;

/**
 * Met en forme un diagnostic avec la ligne fautive et un repère sous la colonne :
 *
 *     givre/helperbook.givre:13:32 · G007 · Type inconnu « textt ». …
 *      13 |     field beginning "Début"  : textt(lines: 3..6)
 *         |                                ^
 */
final class DiagnosticFormatter
{
    public static function format(Diagnostic $diagnostic, string $source, string $file): string
    {
        $line = $diagnostic->span->line;
        $column = $diagnostic->span->column;

        $lines = explode("\n", $source);
        $text = rtrim($lines[$line - 1] ?? '', "\r");

        // Le repère reprend les tabulations de la ligne pour rester aligné.
        $before = mb_substr($text, 0, $column - 1);
        $marker = preg_replace('/[^\t]/u', ' ', $before).'^';

        $gutter = str_repeat(' ', strlen((string) $line));

        return sprintf(
            "%s:%d:%d · %s · %s\n %s | %s\n %s | %s",
            $file,
            $line,
            $column,
            $diagnostic->code,
            $diagnostic->message,
            $line,
            $text,
            $gutter,
            $marker,
        );
    }
}
