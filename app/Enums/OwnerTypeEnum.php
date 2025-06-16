<?php
// filepath: app/Enums/OwnerTypeEnum.php

namespace App\Enums;

enum OwnerTypeEnum: string
{
    case INDIVIDUAL = 'individual';
    case FINANCIAL_COMPANY = 'financial_company';
}