<?php

namespace App\Enums;

enum TransactionType: string
{
    case CASH = 'cash';
    case BARTER = 'barter';
    case HYBRID = 'hybrid';
}