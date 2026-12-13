<?php

namespace App\Models\Concerns;

trait HasMoney
{
    protected function moneyToKobo(float|int|string|null $amount): ?int
    {
        if ($amount === null) {
            return null;
        }

        return (int) round((float) $amount * 100);
    }

    protected function moneyToNaira(int|string|null $amount): ?float
    {
        if ($amount === null) {
            return null;
        }

        return (int) $amount / 100;
    }
}