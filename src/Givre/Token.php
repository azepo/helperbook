<?php

declare(strict_types=1);

namespace Givre;

final readonly class Token
{
    /**
     * @param  string  $value  Texte du jeton ; pour une chaîne, son contenu sans guillemets ni échappements.
     */
    public function __construct(
        public TokenType $type,
        public string $value,
        public Span $span,
    ) {}

    /** Description du jeton pour les messages d'erreur. */
    public function describe(): string
    {
        return match ($this->type) {
            TokenType::Identifier => sprintf('le nom « %s »', $this->value),
            TokenType::String => sprintf('la chaîne "%s"', $this->value),
            TokenType::Integer => sprintf("l'entier %s", $this->value),
            TokenType::End => 'la fin du fichier',
            default => $this->type->isKeyword()
                ? sprintf('le mot-clé « %s »', $this->value)
                : sprintf('« %s »', $this->value),
        };
    }
}
