<?php
// filepath: app/Enums/ContractTypeEnum.php

namespace App\Enums;

enum ContractTypeEnum: string
{
    case MANAGEMENT = 'management'; // Gestion Simplifiée
    case LEASING = 'leasing';
}