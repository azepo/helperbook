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
                "fiche Lieu { }\nfiche lieu { }", 'G001', '« lieu » est déjà déclaré ligne 1', 2,
            ],
            'G002 champ en double' => [
                "fiche Lieu {\n champ nom : ligne\n champ Nom : texte\n}", 'G002', 'Le champ « Nom » existe déjà', 3,
            ],
            'G003 deux consignes' => [
                "fiche Lieu {\n consigne \"a\"\n consigne \"b\"\n}", 'G003', 'a déjà une consigne (ligne 2)', 3,
            ],
            'G004 itération vide' => [
                'iteration Resume { consigne "x" }', 'G004', "n'a aucun champ", 1,
            ],
            'G005 itération inconnue' => [
                "iteration Resume { champ a : texte }\niteration S developpe Resum { champ b : texte }",
                'G005', 'Vouliez-vous dire « Resume » ?', 2,
            ],
            'G005 développe une fiche' => [
                "fiche Lieu { }\niteration S developpe Lieu { champ b : texte }", 'G005', '« Lieu » est une fiche', 2,
            ],
            'G005 se développe elle-même' => [
                'iteration S developpe S { champ b : texte }', 'G005', 'elle-même', 1,
            ],
            'G006 cycle' => [
                "iteration A developpe C { champ a : texte }\niteration B developpe A { champ b : texte }\niteration C developpe B { champ c : texte }",
                'G006', 'A → C → B → A', 1,
            ],
            'G007 type inconnu' => [
                'fiche L { champ a : textee }', 'G007', 'Vouliez-vous dire « texte » ?', 1,
            ],
            'G008 argument inconnu' => [
                'fiche L { champ a : texte(max: 3) }', 'G008', "n'accepte pas l'argument « max »", 1,
            ],
            'G008 argument positionnel' => [
                'fiche L { champ a : texte(3) }', 'G008', 'attend des arguments nommés', 1,
            ],
            'G008 argument en double' => [
                'fiche L { champ a : texte(lignes: 3, lignes: 4) }', 'G008', 'donné deux fois', 1,
            ],
            'G008 mauvais genre de valeur' => [
                'fiche L { champ a : texte(lignes: "beaucoup") }', 'G008', 'attend un entier ou un intervalle, pas une chaîne', 1,
            ],
            'G008 option de choix nommée' => [
                'fiche L { champ a : choix(x: a, b) }', 'G008', 'sans nom d\'argument', 1,
            ],
            'G008 option de choix non nom' => [
                'fiche L { champ a : choix(1, b) }', 'G008', 'est un nom, pas un entier', 1,
            ],
            'G009 intervalle inversé' => [
                'fiche L { champ a : texte(lignes: 6..3) }', 'G009', '« 6..3 » invalide', 1,
            ],
            'G009 intervalle depuis zéro' => [
                'fiche L { champ a : texte(lignes: 0..3) }', 'G009', '« 0..3 » invalide', 1,
            ],
            'G010 une seule option' => [
                'fiche L { champ a : choix(seul) }', 'G010', 'au moins deux options', 1,
            ],
            'G010 option en double' => [
                'fiche L { champ a : choix(un, deux, Un) }', 'G010', '« Un » apparaît deux fois', 1,
            ],
            'G011 nom réservé' => [
                'fiche L { champ created_at : ligne }', 'G011', 'est réservé', 1,
            ],
            'G012 requis en double' => [
                'fiche L { champ a : ligne requis requis }', 'G012', 'plusieurs fois', 1,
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
        $source = "fiche L { champ id : textee }\niteration I { }";

        $codes = array_map(fn (Diagnostic $d) => $d->code, (new Analyzer)->analyze($source)->diagnostics);

        $this->assertSame(['G011', 'G007', 'G004'], $codes);
    }

    public function test_a_syntax_error_becomes_a_single_diagnostic(): void
    {
        $analysis = (new Analyzer)->analyze('fiche { }');

        $this->assertNull($analysis->program);
        $this->assertFalse($analysis->isValid());
        $this->assertSame(Diagnostic::SYNTAX, $analysis->diagnostics[0]->code);
    }
}
