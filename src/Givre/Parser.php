<?php

declare(strict_types=1);

namespace Givre;

use Givre\Ast\Argument;
use Givre\Ast\Declaration;
use Givre\Ast\DeclarationKind;
use Givre\Ast\Field;
use Givre\Ast\Identifier;
use Givre\Ast\IdentifierValue;
use Givre\Ast\Instruction;
use Givre\Ast\IntegerValue;
use Givre\Ast\Program;
use Givre\Ast\RangeValue;
use Givre\Ast\StringValue;
use Givre\Ast\TypeRef;
use Givre\Ast\Value;

/**
 * Analyseur syntaxique en descente récursive : une méthode par règle de la grammaire
 * (voir docs/langage/conception.md § 5.2). S'arrête à la première erreur.
 */
final class Parser
{
    private int $current = 0;

    /**
     * @param  list<Token>  $tokens  Produits par le Lexer, terminés par TokenType::End.
     */
    public function __construct(private readonly array $tokens) {}

    /** @throws SyntaxError */
    public static function parseSource(string $source): Program
    {
        return (new self((new Lexer($source))->tokenize()))->parse();
    }

    /**
     * programme = { declaration } FIN ;
     *
     * @throws SyntaxError
     */
    public function parse(): Program
    {
        $this->current = 0;
        $declarations = [];

        while (! $this->check(TokenType::End)) {
            $declarations[] = $this->declaration();
        }

        return new Program($declarations);
    }

    /** declaration = iteration | sheet ; */
    private function declaration(): Declaration
    {
        $token = $this->peek();

        return match ($token->type) {
            TokenType::Iteration => $this->declarationOf(DeclarationKind::Iteration),
            TokenType::Sheet => $this->declarationOf(DeclarationKind::Sheet),
            default => throw $this->error(
                sprintf('Une déclaration commence par « iteration » ou « sheet », pas par %s.', $token->describe()),
                $token,
            ),
        };
    }

    /**
     * iteration = "iteration" NOM [ CHAINE ] [ "develops" NOM ] bloc ;
     * sheet     = "sheet" NOM [ CHAINE ] bloc ;
     * bloc      = "{" { membre } "}" ;
     */
    private function declarationOf(DeclarationKind $kind): Declaration
    {
        $keyword = $this->advance();
        $name = $this->identifier(sprintf('le nom de %s', $kind->describe()));
        $label = $this->optionalString();

        $develops = null;
        if ($this->check(TokenType::Develops)) {
            $developsKeyword = $this->advance();

            if ($kind === DeclarationKind::Sheet) {
                throw $this->error(
                    'Une fiche ne peut pas utiliser « develops » : seule une itération en développe une autre.',
                    $developsKeyword,
                );
            }

            $develops = $this->identifier("le nom de l'itération développée");
        }

        $openingBrace = $this->expect(TokenType::LeftBrace, sprintf('« { » pour ouvrir le bloc de « %s »', $name->name));

        $instructions = [];
        $fields = [];

        while (! $this->check(TokenType::RightBrace)) {
            $token = $this->peek();

            match ($token->type) {
                TokenType::Instruction => $instructions[] = $this->instruction(),
                TokenType::Field => $fields[] = $this->field(),
                TokenType::End => throw $this->error(sprintf(
                    "Le bloc de « %s », ouvert ligne %d, n'est pas fermé : il manque « } ».",
                    $name->name,
                    $openingBrace->span->line,
                ), $token),
                default => throw $this->error(
                    sprintf('Dans un bloc, on attend « field » ou « instruction », pas %s.', $token->describe()),
                    $token,
                ),
            };
        }

        $this->advance(); // }

        return new Declaration($kind, $name, $label, $develops, $instructions, $fields, $keyword->span);
    }

    /** instruction = "instruction" CHAINE ; */
    private function instruction(): Instruction
    {
        $keyword = $this->advance();
        $text = $this->expect(TokenType::String, 'le texte de la consigne, entre guillemets');

        return new Instruction($text->value, $keyword->span);
    }

    /** field = "field" NOM [ CHAINE ] ":" type { "required" } ; */
    private function field(): Field
    {
        $keyword = $this->advance();
        $name = $this->identifier('le nom du champ');
        $label = $this->optionalString();
        $this->expect(TokenType::Colon, sprintf('« : » puis le type du champ « %s »', $name->name));
        $type = $this->type();

        $required = [];
        while ($this->check(TokenType::Required)) {
            $required[] = $this->advance()->span;
        }

        return new Field($name, $label, $type, $required, $keyword->span);
    }

    /** type = NOM [ "(" [ argument { "," argument } ] ")" ] ; */
    private function type(): TypeRef
    {
        $name = $this->identifier('le type du champ (par exemple text ou line)');
        $arguments = [];

        if ($this->check(TokenType::LeftParen)) {
            $this->advance();

            if (! $this->check(TokenType::RightParen)) {
                do {
                    $arguments[] = $this->argument();
                } while ($this->matchToken(TokenType::Comma));
            }

            $this->expect(TokenType::RightParen, sprintf('« , » ou « ) » dans les arguments de « %s »', $name->name));
        }

        return new TypeRef($name, $arguments);
    }

    /** argument = [ NOM ":" ] valeur [ CHAINE ] ; */
    private function argument(): Argument
    {
        $start = $this->peek();
        $name = null;

        // Deux jetons d'avance : « lines: » est un nom d'argument, « main » une valeur.
        if ($this->check(TokenType::Identifier) && $this->peek(1)->type === TokenType::Colon) {
            $name = $this->identifier("le nom de l'argument");
            $this->advance(); // :
        }

        $value = $this->value();

        // Le libellé d'une option : `main "Principal"`. Le Checker vérifie où il est permis.
        $label = null;
        $labelSpan = null;
        if ($this->check(TokenType::String)) {
            $token = $this->advance();
            $label = $token->value;
            $labelSpan = $token->span;
        }

        return new Argument($name, $value, $start->span, $label, $labelSpan);
    }

    /** valeur = ENTIER [ ".." ENTIER ] | CHAINE | NOM ; */
    private function value(): Value
    {
        $token = $this->peek();

        switch ($token->type) {
            case TokenType::Integer:
                $this->advance();
                if ($this->matchToken(TokenType::DotDot)) {
                    $max = $this->expect(TokenType::Integer, 'un entier après « .. »');

                    return new RangeValue((int) $token->value, (int) $max->value);
                }

                return new IntegerValue((int) $token->value);

            case TokenType::String:
                $this->advance();

                return new StringValue($token->value);

            case TokenType::Identifier:
                $this->advance();

                return new IdentifierValue($token->value);

            default:
                throw $this->error(sprintf(
                    'On attend une valeur (un entier, un intervalle comme 3..6, une chaîne ou un nom), pas %s.',
                    $token->describe(),
                ), $token);
        }
    }

    // --- Outils ---------------------------------------------------------

    private function identifier(string $expected): Identifier
    {
        $token = $this->peek();

        if ($token->type === TokenType::Identifier) {
            $this->advance();

            return new Identifier($token->value, $token->span);
        }

        if ($token->type->isKeyword()) {
            throw $this->error(sprintf(
                'On attend %s, mais « %s » est un mot réservé du langage : choisissez un autre nom.',
                $expected,
                $token->value,
            ), $token);
        }

        throw $this->error(sprintf('On attend %s, pas %s.', $expected, $token->describe()), $token);
    }

    private function optionalString(): ?string
    {
        return $this->check(TokenType::String) ? $this->advance()->value : null;
    }

    private function expect(TokenType $type, string $expected): Token
    {
        if ($this->check($type)) {
            return $this->advance();
        }

        $token = $this->peek();

        throw $this->error(sprintf('On attend %s, pas %s.', $expected, $token->describe()), $token);
    }

    private function matchToken(TokenType $type): bool
    {
        if (! $this->check($type)) {
            return false;
        }

        $this->advance();

        return true;
    }

    private function check(TokenType $type): bool
    {
        return $this->peek()->type === $type;
    }

    private function peek(int $offset = 0): Token
    {
        // Le dernier jeton est End : on ne lit jamais au-delà.
        return $this->tokens[min($this->current + $offset, count($this->tokens) - 1)];
    }

    private function advance(): Token
    {
        $token = $this->peek();

        if ($token->type !== TokenType::End) {
            $this->current++;
        }

        return $token;
    }

    private function error(string $message, Token $token): SyntaxError
    {
        return new SyntaxError($message, $token->span);
    }
}
