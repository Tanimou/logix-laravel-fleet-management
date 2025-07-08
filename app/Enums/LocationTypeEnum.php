<?php

namespace App\Enums;

enum LocationTypeEnum: string
{
    case FIXED = 'fixe';
    case VARIABLE_USAGE = 'utilisation variable';
    case VARIABLE_REVENUE = 'chiffre d\'affaire variable';
    case FINANCIAL_ADVANCE = 'avance financière';
}
