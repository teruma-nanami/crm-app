<?php

namespace App\Repositories;

use App\Enums\DocumentType;
use App\Interfaces\Repositories\DocumentSequenceRepositoryInterface;
use Illuminate\Support\Facades\DB;

class DocumentSequenceRepository implements DocumentSequenceRepositoryInterface
{
    public function next(DocumentType $type, int $year): int
    {
        // 行の作成と加算を1文で原子的に行う。VALUES 側にも LAST_INSERT_ID(1) を使い、
        // 行を新しく作った場合も、直前の別表の AUTO_INCREMENT に影響されず 1 が返るようにする
        DB::insert(
            'INSERT INTO document_sequences (type, year, last_number) VALUES (?, ?, LAST_INSERT_ID(1))'
            .' ON DUPLICATE KEY UPDATE last_number = LAST_INSERT_ID(last_number + 1)',
            [$type->value, $year],
        );

        return (int) DB::selectOne('SELECT LAST_INSERT_ID() AS next_number')?->next_number;
    }
}
