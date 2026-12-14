<?php

namespace App\Repositories;

use App\Interfaces\Repositories\ContactRepositoryInterface;
use App\Models\Contact;
use App\Repositories\Concerns\UpdatesWithLockVersion;
use Illuminate\Pagination\LengthAwarePaginator;

class ContactRepository implements ContactRepositoryInterface
{
    use UpdatesWithLockVersion;

    private const PER_PAGE = 20;

    /** 詳細に載せる直近の活動メモの件数 */
    private const DETAIL_ACTIVITY_LIMIT = 20;

    /** 詳細に載せる関連する商談の件数 */
    private const DETAIL_DEAL_LIMIT = 20;

    public function lockById(string $id): Contact
    {
        return Contact::query()->with('company')->lockForUpdate()->findOrFail($id);
    }

    public function create(array $attributes): Contact
    {
        return Contact::query()->create($attributes)->refresh()->load('company');
    }

    public function delete(Contact $contact): void
    {
        $contact->delete();
    }

    public function referenceCounts(Contact $contact): array
    {
        // 問い合わせの表がまだないため、商談・活動メモだけを数える（後続の Issue が表を作るたびに追加する）
        return [
            'deals' => $contact->deals()->count(),
            'activities' => $contact->activities()->count(),
        ];
    }

    public function withDetail(Contact $contact): Contact
    {
        return $contact->load([
            'company',
            'deals' => fn ($query) => $query
                ->with(['company', 'owner'])
                ->orderByDesc('updated_at')
                ->orderBy('id')
                ->limit(self::DETAIL_DEAL_LIMIT),
            'activities' => fn ($query) => $query
                ->with(['user', 'contact', 'deal'])
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->limit(self::DETAIL_ACTIVITY_LIMIT),
        ]);
    }

    public function withCompany(Contact $contact): Contact
    {
        return $contact->load('company');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Contact::query()->with('company');

        if (! ($filters['include_archived'] ?? false)) {
            $query->notArchived();
        }
        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }
        if (isset($filters['q'])) {
            $keyword = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $keyword)->orWhere('email', 'like', $keyword));
        }

        return $query->orderBy('name')->orderBy('id')->paginate(self::PER_PAGE);
    }
}
