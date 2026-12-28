<?php

namespace App\Queries;

use App\Models\Branch;
use App\Support\AdminListing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class BranchIndexQuery
{
    public const SORTABLE = ['name', 'created_at', 'clients_count', 'coaches_count'];

    public function __construct(protected Request $request) {}

    public function paginate(): LengthAwarePaginator
    {
        $query = Branch::query()
            ->withCount(['clients', 'coaches', 'trainingSessions', 'groupClasses as active_classes_count' => fn ($classes) => $classes->where('is_active', true)])
            ->search($this->request->string('search')->toString());

        $status = $this->request->string('status')->toString();

        if ($status === 'active' || $status === 'inactive') {
            $query->where('is_active', $status === 'active');
        }

        AdminListing::applySort($query, $this->request, self::SORTABLE, 'name', 'asc');

        return $query
            ->paginate(AdminListing::perPage($this->request))
            ->withQueryString();
    }
}
