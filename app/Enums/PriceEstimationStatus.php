<?php

namespace App\Enums;

enum PriceEstimationStatus: string
{
    case PENDING = 'pending';
    case COMPLETED = 'completed';
    case FAILED = 'failed';
}