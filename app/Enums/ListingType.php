<?php

namespace App\Enums;

enum ListingType: string
{
    case SELL = 'sell';
    case BARTER = 'barter';
    case BOTH = 'both';
}