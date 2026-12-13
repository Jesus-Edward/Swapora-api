<?php

namespace App\Enums;

enum OfferItemStatus: string
{
    CASE NEW = 'new';
    CASE LIKE_NEW = 'like_new';
    CASE GOOD = 'good';
    CASE FAIR = 'fair';
    CASE POOR = 'poor';
}
