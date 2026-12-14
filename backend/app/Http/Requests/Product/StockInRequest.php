<?php

namespace App\Http\Requests\Product;

class StockInRequest extends StockOperationRequest
{
    protected function ability(): string
    {
        return 'stockIn';
    }

    protected function minQuantity(): int
    {
        return 1;
    }
}
