<?php

namespace App\UseCases\Contact;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Contact;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\Exceptions\ConflictException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UpdateContactAction
{
    public function __construct(
        private readonly ContactRepositoryInterface $contacts,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 判定の順は、ロック → 権限（403）→ 版（409）（R1-006）。所属企業は変えられない。
     *
     * @param  array<string, mixed>  $attributes  `company_id` は含めない
     */
    public function __invoke(string $id, int $expectedVersion, array $attributes): Contact
    {
        return DB::transaction(function () use ($id, $expectedVersion, $attributes): Contact {
            $contact = $this->contacts->lockById($id);

            Gate::authorize('update', $contact);

            if ($contact->lock_version !== $expectedVersion) {
                throw new ConflictException;
            }

            $before = $this->audit->snapshot($contact);
            $updated = $this->contacts->updateWithLockVersion($contact, $expectedVersion, $attributes);
            $this->audit->updated($updated, $before);

            return $this->contacts->withCompany($updated);
        });
    }
}
