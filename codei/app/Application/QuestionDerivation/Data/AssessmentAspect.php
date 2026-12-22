<?php

declare(strict_types=1);

namespace App\Application\QuestionDerivation\Data;

enum AssessmentAspect: string
{
    case PREDISPOSITION = 'PREDISPOSITION';
    case REALIZATION = 'REALIZATION';

    public function symbol(): string
    {
        return match ($this) {
            self::PREDISPOSITION => 'PROF_Pd',
            self::REALIZATION => 'PROF_Rz',
        };
    }
}
