<?php

namespace App\Http\Requests\Product;

class StocktakeRequest extends StockOperationRequest
{
    protected function ability(): string
    {
        return 'stocktake';
    }

    protected function minQuantity(): int
    {
        return 0;
    }
}
