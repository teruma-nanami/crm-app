<?php

namespace App\Interfaces\Repositories;

use App\Enums\DocumentType;

interface DocumentSequenceRepositoryInterface
{
    /**
     * 帳票の連番を1つ進めて、振った番号を返す（年の最初は1）。
     * 帳票の作成と同じトランザクションの中で呼ぶ。
     */
    public function next(DocumentType $type, int $year): int;
}
