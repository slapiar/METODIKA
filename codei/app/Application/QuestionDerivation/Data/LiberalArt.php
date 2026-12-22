<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Data;

enum LiberalArt: string
{
    case GRAMMAR = 'GRAMMAR';
    case DIALECTIC = 'DIALECTIC';
    case RHETORIC = 'RHETORIC';
    case ARITHMETIC = 'ARITHMETIC';
    case GEOMETRY = 'GEOMETRY';
    case MUSIC = 'MUSIC';
    case ASTRONOMY = 'ASTRONOMY';

    public function area(): string
    {
        return match ($this) {
            self::GRAMMAR,
            self::DIALECTIC,
            self::RHETORIC => 'TRIVIUM',
            self::ARITHMETIC,
            self::GEOMETRY,
            self::MUSIC,
            self::ASTRONOMY => 'QUADRIVIUM',
        };
    }

    public function sssCoordinate(): string
    {
        return match ($this) {
            self::GRAMMAR => 'M',
            self::DIALECTIC => 'P',
            self::RHETORIC => 'C',
            self::ARITHMETIC => 'K',
            self::GEOMETRY => 'G',
            self::MUSIC => 'V',
            self::ASTRONOMY => 'R',
        };
    }
}
