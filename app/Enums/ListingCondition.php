<?php

namespace App\Enums;

enum ListingCondition: string
{
    case NEW = 'new';
    case LIKE_NEW = 'like_new';
    case GOOD = 'good';
    case FAIR = 'fair';
    case POOR = 'poor';
}