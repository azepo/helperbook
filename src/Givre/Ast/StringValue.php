<?php

declare(strict_types=1);

namespace Givre\Ast;

final readonly class StringValue implements Value
{
    public const DESCRIPTION = 'une chaîne';

    public function __construct(
        public string $value,
    ) {}

    public function describe(): string
    {
        return self::DESCRIPTION;
    }

    public function toSource(): string
    {
        return self::quote($this->value);
    }

    /** Écrit une chaîne Givre, avec ses échappements. */
    public static function quote(string $text): string
    {
        return '"'.strtr($text, ['\\' => '\\\\', '"' => '\\"', "\n" => '\\n']).'"';
    }
}
