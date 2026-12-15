<?php

namespace App\Enums;

enum DocumentType: int
{
    case Quote = 1;
    case Order = 2;
    case Invoice = 3;

    /** 番号の接頭辞（Q-2026-0001） */
    public function prefix(): string
    {
        return match ($this) {
            self::Quote => 'Q',
            self::Order => 'O',
            self::Invoice => 'I',
        };
    }

    /**
     * 番号を組み立てる。連番は4桁以上でゼロ埋めする（10,000件目以降は5桁）。
     */
    public function formatNumber(int $year, int $sequence): string
    {
        return sprintf('%s-%d-%04d', $this->prefix(), $year, $sequence);
    }
}
