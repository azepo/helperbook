<?php

declare(strict_types=1);

namespace Tests\Unit\Givre;

use Givre\Lexer;
use Givre\SyntaxError;
use Givre\Token;
use Givre\TokenType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LexerTest extends TestCase
{
    public function test_it_recognises_every_kind_of_token(): void
    {
        $tokens = (new Lexer('iteration sheet field instruction develops required name "Début" 42 { } ( ) : , ..'))->tokenize();

        $this->assertSame([
            TokenType::Iteration, TokenType::Sheet, TokenType::Field, TokenType::Instruction,
            TokenType::Develops, TokenType::Required, TokenType::Identifier, TokenType::String,
            TokenType::Integer, TokenType::LeftBrace, TokenType::RightBrace, TokenType::LeftParen,
            TokenType::RightParen, TokenType::Colon, TokenType::Comma, TokenType::DotDot, TokenType::End,
        ], array_map(fn (Token $token) => $token->type, $tokens));

        $this->assertSame('Début', $tokens[7]->value);
        $this->assertSame('42', $tokens[8]->value);
    }

    public function test_a_range_is_two_integers_around_dot_dot(): void
    {
        $tokens = (new Lexer('3..6'))->tokenize();

        $this->assertSame(
            [['3', TokenType::Integer], ['..', TokenType::DotDot], ['6', TokenType::Integer]],
            array_map(fn (Token $token) => [$token->value, $token->type], array_slice($tokens, 0, 3)),
        );
    }

    public function test_comments_and_whitespace_are_skipped(): void
    {
        $tokens = (new Lexer("// une note\n\t  field // une autre\r\n"))->tokenize();

        $this->assertCount(2, $tokens);
        $this->assertSame(TokenType::Field, $tokens[0]->type);
    }

    public function test_positions_count_characters_not_bytes(): void
    {
        $tokens = (new Lexer("field \"Rôle\" :\n  x"))->tokenize();

        // « Rôle » occupe 6 caractères (guillemets compris) mais 7 octets.
        $this->assertSame([1, 14], [$tokens[2]->span->line, $tokens[2]->span->column]);
        $this->assertSame([2, 3], [$tokens[3]->span->line, $tokens[3]->span->column]);
    }

    public function test_a_byte_order_mark_is_ignored(): void
    {
        $tokens = (new Lexer("\u{FEFF}sheet"))->tokenize();

        $this->assertSame(TokenType::Sheet, $tokens[0]->type);
        $this->assertSame(1, $tokens[0]->span->column);
    }

    public function test_string_escapes(): void
    {
        $tokens = (new Lexer('"a \"b\" \\\\ c\nd"'))->tokenize();

        $this->assertSame("a \"b\" \\ c\nd", $tokens[0]->value);
    }

    /** @return array<string, array{string, string, int, int}> */
    public static function invalidSources(): array
    {
        return [
            'nom accentué' => ['field début', 'sans accent : « début »', 1, 7],
            'chaîne non terminée' => ["field x \"abc\n", 'Chaîne non terminée', 1, 9],
            'échappement inconnu' => ['"a\\tb"', 'Échappement inconnu « \\t »', 1, 3],
            'point isolé' => ['3.6', 'Point isolé', 1, 2],
            'guillemets typographiques' => ['field x «Nom»', 'guillemets droits', 1, 9],
            'caractère inattendu' => ['field ; x', 'Caractère inattendu « ; »', 1, 7],
            'nombre trop grand' => ['1234567890', 'Nombre trop grand', 1, 1],
        ];
    }

    #[DataProvider('invalidSources')]
    public function test_lexical_errors_are_reported_with_their_position(string $source, string $message, int $line, int $column): void
    {
        try {
            (new Lexer($source))->tokenize();
            $this->fail('Une SyntaxError était attendue.');
        } catch (SyntaxError $error) {
            $this->assertStringContainsString($message, $error->getMessage());
            $this->assertSame([$line, $column], [$error->span->line, $error->span->column]);
        }
    }
}
