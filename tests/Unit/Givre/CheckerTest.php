<?php

declare(strict_types=1);

namespace Tests\Unit\Givre;

use Givre\Analyzer;
use Givre\Diagnostic;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CheckerTest extends TestCase
{
    public function test_the_helperbook_description_is_valid(): void
    {
        $analysis = (new Analyzer)->analyze((string) file_get_contents(__DIR__.'/../../../givre/helperbook.givre'));

        $this->assertSame([], $analysis->diagnostics);
        $this->assertTrue($analysis->isValid());
    }

    /** @return array<string, array{string, string, string, int}> */
    public static function invalidPrograms(): array
    {
        return [
            'G001 déclaration en double' => [
                "sheet Location { }\nsheet location { }", 'G001', '« location » est déjà déclaré ligne 1', 2,
            ],
            'G002 champ en double' => [
                "sheet Location {\n field name : line\n field Name : text\n}", 'G002', 'Le champ « Name » existe déjà', 3,
            ],
            'G003 deux consignes' => [
                "sheet Location {\n instruction \"a\"\n instruction \"b\"\n}", 'G003', 'a déjà une consigne (ligne 2)', 3,
            ],
            'G004 itération vide' => [
                'iteration Summary { instruction "x" }', 'G004', "n'a aucun champ", 1,
            ],
            'G005 itération inconnue' => [
                "iteration Summary { field a : text }\niteration S develops Sumary { field b : text }",
                'G005', 'Vouliez-vous dire « Summary » ?', 2,
            ],
            'G005 développe une fiche' => [
                "sheet Location { }\niteration S develops Location { field b : text }", 'G005', '« Location » est une fiche', 2,
            ],
            'G005 se développe elle-même' => [
                'iteration S develops S { field b : text }', 'G005', 'elle-même', 1,
            ],
            'G006 cycle' => [
                "iteration A develops C { field a : text }\niteration B develops A { field b : text }\niteration C develops B { field c : text }",
                'G006', 'A → C → B → A', 1,
            ],
            'G007 type inconnu' => [
                'sheet L { field a : textt }', 'G007', 'Vouliez-vous dire « text » ?', 1,
            ],
            'G008 argument inconnu' => [
                'sheet L { field a : text(max: 3) }', 'G008', "n'accepte pas l'argument « max »", 1,
            ],
            'G008 argument positionnel' => [
                'sheet L { field a : text(3) }', 'G008', 'attend des arguments nommés', 1,
            ],
            'G008 argument en double' => [
                'sheet L { field a : text(lines: 3, lines: 4) }', 'G008', 'donné deux fois', 1,
            ],
            'G008 mauvais genre de valeur' => [
                'sheet L { field a : text(lines: "many") }', 'G008', 'attend un entier ou un intervalle, pas une chaîne', 1,
            ],
            'G008 libellé hors choice' => [
                'sheet L { field a : text(lines: 3 "trois") }', 'G008', 'Seules les options de « choice » ont un libellé', 1,
            ],
            'G008 option de choix nommée' => [
                'sheet L { field a : choice(x: a, b) }', 'G008', 'sans nom d\'argument', 1,
            ],
            'G008 option de choix non nom' => [
                'sheet L { field a : choice(1, b) }', 'G008', 'est un nom, pas un entier', 1,
            ],
            'G009 intervalle inversé' => [
                'sheet L { field a : text(lines: 6..3) }', 'G009', '« 6..3 » invalide', 1,
            ],
            'G009 intervalle depuis zéro' => [
                'sheet L { field a : text(lines: 0..3) }', 'G009', '« 0..3 » invalide', 1,
            ],
            'G010 une seule option' => [
                'sheet L { field a : choice(single) }', 'G010', 'au moins deux options', 1,
            ],
            'G010 option en double' => [
                'sheet L { field a : choice(one, two, One) }', 'G010', '« One » apparaît deux fois', 1,
            ],
            'G011 nom réservé' => [
                'sheet L { field created_at : line }', 'G011', 'est réservé', 1,
            ],
            'G012 requis en double' => [
                'sheet L { field a : line required required }', 'G012', 'plusieurs fois', 1,
            ],
        ];
    }

    #[DataProvider('invalidPrograms')]
    public function test_each_rule_is_reported(string $source, string $code, string $message, int $line): void
    {
        $diagnostics = (new Analyzer)->analyze($source)->diagnostics;

        $this->assertCount(1, $diagnostics, implode("\n", array_map(fn (Diagnostic $d) => "{$d->code} {$d->message}", $diagnostics)));
        $this->assertSame($code, $diagnostics[0]->code);
        $this->assertStringContainsString($message, $diagnostics[0]->message);
        $this->assertSame($line, $diagnostics[0]->span->line);
    }

    public function test_all_errors_are_reported_at_once_in_file_order(): void
    {
        $source = "sheet L { field id : textt }\niteration I { }";

        $codes = array_map(fn (Diagnostic $d) => $d->code, (new Analyzer)->analyze($source)->diagnostics);

        $this->assertSame(['G011', 'G007', 'G004'], $codes);
    }

    public function test_a_syntax_error_becomes_a_single_diagnostic(): void
    {
        $analysis = (new Analyzer)->analyze('sheet { }');

        $this->assertNull($analysis->program);
        $this->assertFalse($analysis->isValid());
        $this->assertSame(Diagnostic::SYNTAX, $analysis->diagnostics[0]->code);
    }
}
