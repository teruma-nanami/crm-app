<?php

namespace App\UseCases\Contact;

use App\Interfaces\Repositories\CompanyRepositoryInterface;
use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Contact;
use App\UseCases\Shared\AuditTrail;
use App\UseCases\Shared\RelationGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CreateContactAction
{
    public function __construct(
        private readonly ContactRepositoryInterface $contacts,
        private readonly CompanyRepositoryInterface $companies,
        private readonly RelationGuard $guard,
        private readonly AuditTrail $audit,
    ) {}

    /**
     * 所属企業の行をロックしてから、アーカイブされていないことを確かめて作る。
     *
     * @param  array<string, mixed>  $attributes  `company_id` を含む
     */
    public function __invoke(array $attributes): Contact
    {
        Gate::authorize('create', Contact::class);

        return DB::transaction(function () use ($attributes): Contact {
            $company = $this->companies->lockById((string) $attributes['company_id']);
            $this->guard->assertNotArchived($company);

            $contact = $this->contacts->create($attributes);
            $this->audit->created($contact);

            return $contact;
        });
    }
}
