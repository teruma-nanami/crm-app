<?php

namespace App\UseCases\Shared;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Interfaces\Repositories\DealRepositoryInterface;
use App\Models\Company;
use App\UseCases\Shared\Exceptions\BusinessRuleException;

/**
 * 関連の整合の検証（ADR 14）。企業と担当者・商談を一緒に指定するときは同じ企業に属していること、
 * アーカイブ済みのものを新しく関連づけないことを確かめる。違えば 422（項目キーつき）。
 * 呼び出し元の Action が、トランザクションの中で使う。
 * 担当者・商談は行をロックしてから確かめる（商談の企業変更・アーカイブとの競合を防ぐ。R1-008）。
 */
class RelationGuard
{
    public function __construct(
        private readonly ContactRepositoryInterface $contacts,
        private readonly DealRepositoryInterface $deals,
    ) {}

    /**
     * 担当者・商談が指定した企業に所属していること。指定しないものは確かめない。
     */
    public function assertSameCompany(string $companyId, ?string $contactId, ?string $dealId = null): void
    {
        if ($contactId !== null && $this->contacts->lockById($contactId)->company_id !== $companyId) {
            throw new BusinessRuleException(
                '選択した担当者は、この企業に所属していません',
                ['contact_id' => ['選択した担当者は、この企業に所属していません']],
            );
        }

        if ($dealId !== null && $this->deals->lockById($dealId)->company_id !== $companyId) {
            throw new BusinessRuleException(
                '選択した商談は、この企業のものではありません',
                ['deal_id' => ['選択した商談は、この企業のものではありません']],
            );
        }
    }

    /**
     * 新しく関連づける企業・担当者・商談がアーカイブされていないこと。指定しないものは確かめない。
     */
    public function assertNotArchived(?Company $company, ?string $contactId = null, ?string $dealId = null): void
    {
        if ($company?->isArchived()) {
            throw new BusinessRuleException(
                'アーカイブされた企業は選べません',
                ['company_id' => ['アーカイブされた企業は選べません']],
            );
        }

        if ($contactId !== null && $this->contacts->lockById($contactId)->isArchived()) {
            throw new BusinessRuleException(
                'アーカイブされた担当者は選べません',
                ['contact_id' => ['アーカイブされた担当者は選べません']],
            );
        }

        if ($dealId !== null && $this->deals->lockById($dealId)->isArchived()) {
            throw new BusinessRuleException(
                'アーカイブされた商談は選べません',
                ['deal_id' => ['アーカイブされた商談は選べません']],
            );
        }
    }
}
