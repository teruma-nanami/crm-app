<?php

namespace App\Enums;

enum DealStage: int
{
    case FirstContact = 1;
    case Hearing = 2;
    case Proposal = 3;
    case QuoteSubmitted = 4;
    case Negotiation = 5;
    case Won = 6;
    case Lost = 7;

    public function label(): string
    {
        return match ($this) {
            self::FirstContact => '初回接触',
            self::Hearing => 'ヒアリング',
            self::Proposal => '提案',
            self::QuoteSubmitted => '見積提出',
            self::Negotiation => '交渉',
            self::Won => '受注',
            self::Lost => '失注',
        };
    }

    /** 進行中（初回接触〜交渉）か。受注・失注は終了した商談 */
    public function isOpen(): bool
    {
        return $this->value <= self::Negotiation->value;
    }

    /**
     * 登録・ステージ変更で選べる値（初回接触〜交渉）。
     *
     * @return list<int>
     */
    public static function openValues(): array
    {
        return array_map(
            fn (self $stage): int => $stage->value,
            array_filter(self::cases(), fn (self $stage): bool => $stage->isOpen()),
        );
    }
}
