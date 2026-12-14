<?php

namespace App\UseCases\Shared;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Company;
use App\UseCases\Shared\Exceptions\BusinessRuleException;

/**
 * 関連の整合の検証（ADR 14）。企業と担当者を一緒に指定するときは同じ企業に属していること、
 * アーカイブ済みのものを新しく関連づけないことを確かめる。違えば 422（項目キーつき）。
 * 呼び出し元の Action が、トランザクションの中で使う。
 */
class RelationGuard
{
    public function __construct(private readonly ContactRepositoryInterface $contacts) {}

    /**
     * 担当者が指定した企業に所属していること。担当者を指定しなければ何もしない。
     */
    public function assertSameCompany(string $companyId, ?string $contactId): void
    {
        if ($contactId === null) {
            return;
        }

        if ($this->contacts->lockById($contactId)->company_id !== $companyId) {
            throw new BusinessRuleException(
                '選択した担当者は、この企業に所属していません',
                ['contact_id' => ['選択した担当者は、この企業に所属していません']],
            );
        }
    }

    /**
     * 新しく関連づける企業・担当者がアーカイブされていないこと。指定しないものは確かめない。
     */
    public function assertNotArchived(?Company $company, ?string $contactId = null): void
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
    }
}
