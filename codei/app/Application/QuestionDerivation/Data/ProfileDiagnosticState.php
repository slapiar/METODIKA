<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Data;

use InvalidArgumentException;

enum ProfileDiagnosticState: string
{
    case MATURE_PREDISPOSITION = 'MATURE_PREDISPOSITION';
    case DEVELOPED_COMPETENCE = 'DEVELOPED_COMPETENCE';
    case UNPROCESSED_TALENT = 'UNPROCESSED_TALENT';
    case OUT_OF_DOMAIN = 'OUT_OF_DOMAIN';

    public static function fromBinary(int $predispositionValue, int $realizationValue): self
    {
        if (! in_array($predispositionValue, [0, 1], true) || ! in_array($realizationValue, [0, 1], true)) {
            throw new InvalidArgumentException('Predispozícia a realizácia musia byť binárne hodnoty 0 alebo 1.');
        }

        return match ([$predispositionValue, $realizationValue]) {
            [1, 1] => self::MATURE_PREDISPOSITION,
            [0, 1] => self::DEVELOPED_COMPETENCE,
            [1, 0] => self::UNPROCESSED_TALENT,
            [0, 0] => self::OUT_OF_DOMAIN,
        };
    }

    public function isCompetenceConfirmed(): bool
    {
        return match ($this) {
            self::MATURE_PREDISPOSITION,
            self::DEVELOPED_COMPETENCE => true,
            self::UNPROCESSED_TALENT,
            self::OUT_OF_DOMAIN => false,
        };
    }
}
