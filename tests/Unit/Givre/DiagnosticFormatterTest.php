<?php

declare(strict_types=1);

namespace Tests\Unit\Givre;

use Givre\Diagnostic;
use Givre\DiagnosticFormatter;
use Givre\Span;
use PHPUnit\Framework\TestCase;

final class DiagnosticFormatterTest extends TestCase
{
    public function test_the_marker_is_under_the_column_even_after_accents_and_tabs(): void
    {
        $source = "fiche L {\n\tchamp \"Rôle\" x : y\n}";
        $diagnostic = new Diagnostic('G000', 'Message.', new Span(2, 15));

        $this->assertSame(
            "f.givre:2:15 · G000 · Message.\n".
            " 2 | \tchamp \"Rôle\" x : y\n".
            "   | \t             ^",
            DiagnosticFormatter::format($diagnostic, $source, 'f.givre'),
        );
    }
}
