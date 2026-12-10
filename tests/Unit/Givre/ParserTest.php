<?php

declare(strict_types=1);

namespace Tests\Unit\Givre;

use Givre\Ast\DeclarationKind;
use Givre\Ast\IdentifierValue;
use Givre\Ast\RangeValue;
use Givre\Parser;
use Givre\SyntaxError;
use Givre\TreePrinter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParserTest extends TestCase
{
    private const HELPERBOOK = __DIR__.'/../../../givre/helperbook.givre';

    public function test_it_parses_the_helperbook_description(): void
    {
        $program = Parser::parseSource((string) file_get_contents(self::HELPERBOOK));

        $this->assertSame(['Resume', 'Structure'], array_map(fn ($d) => $d->name->name, $program->iterations()));
        $this->assertSame(['Personnage', 'Lieu'], array_map(fn ($d) => $d->name->name, $program->sheets()));

        [$resume, $structure] = $program->iterations();

        $this->assertSame("Résumé de l'histoire", $resume->label);
        $this->assertNull($resume->develops);
        $this->assertTrue($resume->fields[0]->isRequired());

        $this->assertSame('Resume', $structure->develops?->name);
        $this->assertSame(['debut', 'milieu', 'fin'], array_map(fn ($f) => $f->name->name, $structure->fields));
        $this->assertSame('Début', $structure->fields[0]->label);

        $lines = $structure->fields[0]->type->arguments[0];
        $this->assertSame('lignes', $lines->name?->name);
        $this->assertEquals(new RangeValue(3, 6), $lines->value);
    }

    public function test_labels_instructions_and_arguments_are_optional(): void
    {
        $program = Parser::parseSource('fiche Lieu { champ nom : ligne }');
        $sheet = $program->declarations[0];

        $this->assertSame(DeclarationKind::Sheet, $sheet->kind);
        $this->assertNull($sheet->label);
        $this->assertSame([], $sheet->instructions);
        $this->assertNull($sheet->fields[0]->label);
        $this->assertSame([], $sheet->fields[0]->type->arguments);
        $this->assertFalse($sheet->fields[0]->isRequired());
    }

    public function test_positional_arguments(): void
    {
        $type = Parser::parseSource('fiche P { champ role : choix(principal, secondaire) }')
            ->declarations[0]->fields[0]->type;

        $this->assertNull($type->arguments[0]->name);
        $this->assertEquals(new IdentifierValue('secondaire'), $type->arguments[1]->value);
    }

    public function test_an_empty_file_is_an_empty_program(): void
    {
        $this->assertSame([], Parser::parseSource("// rien\n")->declarations);
    }

    public function test_printing_then_parsing_again_gives_the_same_text(): void
    {
        $printer = new TreePrinter;
        $printed = $printer->print(Parser::parseSource((string) file_get_contents(self::HELPERBOOK)));

        $this->assertSame($printed, $printer->print(Parser::parseSource($printed)));
    }

    /** @return array<string, array{string, string, int, int}> */
    public static function invalidSources(): array
    {
        return [
            'déclaration inconnue' => ['champ x : texte', 'commence par « iteration » ou « fiche »', 1, 1],
            'mot réservé comme nom' => ['fiche champ { }', '« champ » est un mot réservé', 1, 7],
            'accolade manquante' => ['fiche Lieu champ', '« { » pour ouvrir le bloc de « Lieu »', 1, 12],
            'bloc non fermé' => ["fiche Lieu {\n  champ nom : ligne\n", 'ouvert ligne 1, n\'est pas fermé', 3, 1],
            'membre inconnu' => ['fiche Lieu { nom : ligne }', 'on attend « champ » ou « consigne »', 1, 14],
            'deux-points manquant' => ['fiche Lieu { champ nom ligne }', '« : » puis le type du champ « nom »', 1, 24],
            'type manquant' => ['fiche Lieu { champ nom : }', 'le type du champ', 1, 26],
            'consigne sans texte' => ['fiche Lieu { consigne Lieu }', 'le texte de la consigne', 1, 23],
            'developpe sur une fiche' => ['fiche Lieu developpe Resume { }', 'Une fiche ne peut pas utiliser « developpe »', 1, 12],
            'parenthèse non fermée' => ['fiche L { champ a : texte(lignes: 3 }', '« , » ou « ) »', 1, 37],
            'intervalle incomplet' => ['fiche L { champ a : texte(lignes: 3..) }', 'un entier après « .. »', 1, 38],
            'valeur manquante' => ['fiche L { champ a : texte(lignes: ) }', 'On attend une valeur', 1, 35],
        ];
    }

    #[DataProvider('invalidSources')]
    public function test_syntax_errors_are_reported_with_their_position(string $source, string $message, int $line, int $column): void
    {
        try {
            Parser::parseSource($source);
            $this->fail('Une SyntaxError était attendue.');
        } catch (SyntaxError $error) {
            $this->assertStringContainsString($message, $error->getMessage());
            $this->assertSame([$line, $column], [$error->span->line, $error->span->column]);
        }
    }
}
