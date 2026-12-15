<?php

declare(strict_types=1);

namespace Givre;

/**
 * Analyseur lexical : découpe le texte source en jetons.
 *
 * Le source est lu octet par octet. Les octets non ASCII (UTF-8) ne sont
 * permis que dans les chaînes et les commentaires.
 */
final class Lexer
{
    private const KEYWORDS = [
        'iteration' => TokenType::Iteration,
        'sheet' => TokenType::Sheet,
        'field' => TokenType::Field,
        'instruction' => TokenType::Instruction,
        'develops' => TokenType::Develops,
        'required' => TokenType::Required,
    ];

    private const SYMBOLS = [
        '{' => TokenType::LeftBrace,
        '}' => TokenType::RightBrace,
        '(' => TokenType::LeftParen,
        ')' => TokenType::RightParen,
        ':' => TokenType::Colon,
        ',' => TokenType::Comma,
    ];

    /** Au-delà, un entier ne tient plus sûrement dans un int PHP. */
    private const MAX_DIGITS = 9;

    private int $pos = 0;

    private int $line = 1;

    private int $column = 1;

    private readonly int $length;

    public function __construct(private readonly string $source)
    {
        $this->length = strlen($source);
    }

    /**
     * @return list<Token> Le dernier jeton est toujours TokenType::End.
     *
     * @throws SyntaxError
     */
    public function tokenize(): array
    {
        // Marque d'ordre des octets (BOM) laissée par certains éditeurs Windows.
        $this->pos = str_starts_with($this->source, "\u{FEFF}") ? 3 : 0;
        $this->line = 1;
        $this->column = 1;

        $tokens = [];

        while (true) {
            $this->skipWhitespaceAndComments();
            $span = new Span($this->line, $this->column);

            if ($this->pos >= $this->length) {
                $tokens[] = new Token(TokenType::End, '', $span);

                return $tokens;
            }

            $tokens[] = $this->nextToken($span);
        }
    }

    private function nextToken(Span $span): Token
    {
        $char = $this->source[$this->pos];

        if (isset(self::SYMBOLS[$char])) {
            $this->advance();

            return new Token(self::SYMBOLS[$char], $char, $span);
        }

        if ($char === '.') {
            if ($this->peek(1) === '.') {
                $this->advance();
                $this->advance();

                return new Token(TokenType::DotDot, '..', $span);
            }

            throw new SyntaxError("Point isolé : un intervalle s'écrit avec deux points, par exemple 3..6.", $span);
        }

        if ($char === '"') {
            return $this->string($span);
        }

        if (ctype_digit($char)) {
            return $this->integer($span);
        }

        if (ctype_alpha($char) || $char === '_' || ord($char) >= 0x80) {
            return $this->word($span);
        }

        throw new SyntaxError(sprintf('Caractère inattendu « %s ».', $char), $span);
    }

    private function word(Span $span): Token
    {
        $start = $this->pos;

        while ($this->pos < $this->length && $this->isWordByte($this->source[$this->pos])) {
            $this->advance();
        }

        $word = substr($this->source, $start, $this->pos - $start);

        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $word) === 1) {
            return new Token(self::KEYWORDS[$word] ?? TokenType::Identifier, $word, $span);
        }

        if (preg_match('/^[\p{L}_][\p{L}\p{N}_]*$/u', $word) === 1) {
            throw new SyntaxError(sprintf(
                "Les noms s'écrivent sans accent : « %s ». Les accents vont dans les libellés entre guillemets.",
                $word,
            ), $span);
        }

        $first = mb_substr($word, 0, 1);
        $hint = in_array($first, ['«', '»', '“', '”', '„'], true)
            ? ' Les chaînes s\'écrivent entre guillemets droits : "…".'
            : '';

        throw new SyntaxError(sprintf('Caractère inattendu « %s ».%s', $first, $hint), $span);
    }

    private function integer(Span $span): Token
    {
        $start = $this->pos;

        while ($this->pos < $this->length && ctype_digit($this->source[$this->pos])) {
            $this->advance();
        }

        $digits = substr($this->source, $start, $this->pos - $start);

        if (strlen($digits) > self::MAX_DIGITS) {
            throw new SyntaxError(sprintf('Nombre trop grand : %s.', $digits), $span);
        }

        return new Token(TokenType::Integer, $digits, $span);
    }

    private function string(Span $span): Token
    {
        $this->advance(); // guillemet ouvrant
        $value = '';

        while (true) {
            if ($this->pos >= $this->length || $this->source[$this->pos] === "\n") {
                throw new SyntaxError('Chaîne non terminée : il manque le guillemet fermant ".', $span);
            }

            $char = $this->source[$this->pos];

            if ($char === '"') {
                $this->advance();

                return new Token(TokenType::String, $value, $span);
            }

            if ($char === '\\') {
                $escapeSpan = new Span($this->line, $this->column);
                $this->advance();
                $next = $this->peek(0);
                $value .= match ($next) {
                    '"' => '"',
                    '\\' => '\\',
                    'n' => "\n",
                    default => throw new SyntaxError(sprintf(
                        'Échappement inconnu « \\%s ». Échappements possibles : \\", \\\\ et \\n.',
                        $next,
                    ), $escapeSpan),
                };
                $this->advance();

                continue;
            }

            $value .= $char;
            $this->advance();
        }
    }

    private function skipWhitespaceAndComments(): void
    {
        while ($this->pos < $this->length) {
            $char = $this->source[$this->pos];

            if ($char === ' ' || $char === "\t" || $char === "\r" || $char === "\n") {
                $this->advance();
            } elseif ($char === '/' && $this->peek(1) === '/') {
                while ($this->pos < $this->length && $this->source[$this->pos] !== "\n") {
                    $this->advance();
                }
            } else {
                return;
            }
        }
    }

    private function advance(): void
    {
        $byte = $this->source[$this->pos];
        $this->pos++;

        if ($byte === "\n") {
            $this->line++;
            $this->column = 1;
        } elseif ((ord($byte) & 0xC0) !== 0x80) {
            // Les octets de continuation UTF-8 (10xxxxxx) n'ouvrent pas un nouveau caractère.
            $this->column++;
        }
    }

    private function peek(int $offset): string
    {
        return $this->source[$this->pos + $offset] ?? '';
    }

    private function isWordByte(string $byte): bool
    {
        return ctype_alnum($byte) || $byte === '_' || ord($byte) >= 0x80;
    }
}
