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

        $this->assertSame(['Summary', 'Structure'], array_map(fn ($d) => $d->name->name, $program->iterations()));
        $this->assertSame(['Character', 'Location'], array_map(fn ($d) => $d->name->name, $program->sheets()));

        [$summary, $structure] = $program->iterations();

        $this->assertSame("Résumé de l'histoire", $summary->label);
        $this->assertNull($summary->develops);
        $this->assertTrue($summary->fields[0]->isRequired());

        $this->assertSame('Summary', $structure->develops?->name);
        $this->assertSame(['beginning', 'middle', 'end'], array_map(fn ($f) => $f->name->name, $structure->fields));
        $this->assertSame('Début', $structure->fields[0]->label);

        $lines = $structure->fields[0]->type->arguments[0];
        $this->assertSame('lines', $lines->name?->name);
        $this->assertEquals(new RangeValue(3, 6), $lines->value);
    }

    public function test_labels_instructions_and_arguments_are_optional(): void
    {
        $program = Parser::parseSource('sheet Location { field name : line }');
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
        $type = Parser::parseSource('sheet P { field role : choice(main, secondary) }')
            ->declarations[0]->fields[0]->type;

        $this->assertNull($type->arguments[0]->name);
        $this->assertEquals(new IdentifierValue('secondary'), $type->arguments[1]->value);
    }

    public function test_choice_options_may_have_a_label(): void
    {
        $type = Parser::parseSource('sheet P { field importance : choice(main "Principal", minor) }')
            ->declarations[0]->fields[0]->type;
        [$main, $minor] = $type->arguments;

        $this->assertEquals(new IdentifierValue('main'), $main->value);
        $this->assertSame('Principal', $main->label);
        $this->assertSame([1, 42], [$main->labelSpan?->line, $main->labelSpan?->column]);
        $this->assertNull($minor->label);
        $this->assertSame('choice(main "Principal", minor)', $type->toSource());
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
            'déclaration inconnue' => ['field x : text', 'commence par « iteration » ou « sheet »', 1, 1],
            'mot réservé comme nom' => ['sheet field { }', '« field » est un mot réservé', 1, 7],
            'accolade manquante' => ['sheet Location field', '« { » pour ouvrir le bloc de « Location »', 1, 16],
            'bloc non fermé' => ["sheet Location {\n  field name : line\n", 'ouvert ligne 1, n\'est pas fermé', 3, 1],
            'membre inconnu' => ['sheet Location { name : line }', 'on attend « field » ou « instruction »', 1, 18],
            'deux-points manquant' => ['sheet Location { field name line }', '« : » puis le type du champ « name »', 1, 29],
            'type manquant' => ['sheet Location { field name : }', 'le type du champ', 1, 31],
            'consigne sans texte' => ['sheet Location { instruction Location }', 'le texte de la consigne', 1, 30],
            'develops sur une fiche' => ['sheet Location develops Summary { }', 'Une fiche ne peut pas utiliser « develops »', 1, 16],
            'parenthèse non fermée' => ['sheet L { field a : text(lines: 3 }', '« , » ou « ) »', 1, 35],
            'intervalle incomplet' => ['sheet L { field a : text(lines: 3..) }', 'un entier après « .. »', 1, 36],
            'valeur manquante' => ['sheet L { field a : text(lines: ) }', 'On attend une valeur', 1, 33],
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
