<?php

namespace App\UseCases\Contact;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Contact;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ArchiveContactAction
{
    public function __construct(
        private readonly ContactRepositoryInterface $contacts,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。版つきの操作ではないため、
     * 取り直した最新の版で更新し、`lock_version` を1進める。
     */
    public function __invoke(string $id): Contact
    {
        return DB::transaction(function () use ($id): Contact {
            $contact = $this->contacts->lockById($id);

            Gate::authorize('archive', $contact);

            if ($contact->isArchived()) {
                throw new BusinessRuleException('すでにアーカイブされています');
            }

            $before = $this->audit->snapshot($contact);
            $updated = $this->contacts->updateWithLockVersion($contact, $contact->lock_version, ['archived_at' => now()]);
            $this->audit->stateChanged($updated, $before);

            return $this->contacts->withCompany($updated);
        });
    }
}
