<?php

namespace App\UseCases\Contact;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Contact;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\BusinessRuleException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UnarchiveContactAction
{
    public function __construct(
        private readonly ContactRepositoryInterface $contacts,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 状態（422）。`lock_version` を1進める。
     */
    public function __invoke(string $id): Contact
    {
        return DB::transaction(function () use ($id): Contact {
            $contact = $this->contacts->lockById($id);

            Gate::authorize('unarchive', $contact);

            if (! $contact->isArchived()) {
                throw new BusinessRuleException('アーカイブされていません');
            }

            $before = $this->audit->snapshot($contact);
            $updated = $this->contacts->updateWithLockVersion($contact, $contact->lock_version, ['archived_at' => null]);
            $this->audit->stateChanged($updated, $before);

            return $this->contacts->withCompany($updated);
        });
    }
}
