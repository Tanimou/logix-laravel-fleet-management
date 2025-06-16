<?php
// filepath: app/Enums/LeasingRentTypeEnum.php

namespace App\Enums;

enum LeasingRentTypeEnum: string
{
    case FIXED = 'fixed';
    case VARIABLE_USAGE = 'variable_usage';
    case VARIABLE_REVENUE = 'variable_revenue_percentage';
    case ADVANCED_FINANCIAL = 'variable_revenue_interest';
}