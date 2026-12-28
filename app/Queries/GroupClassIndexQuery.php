<?php

namespace App\Queries;

use App\Models\GroupClass;
use App\Support\AdminListing;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class GroupClassIndexQuery
{
    public const SORTABLE = ['name', 'starts_on', 'created_at'];

    public function __construct(protected Request $request) {}

    public function paginate(): LengthAwarePaginator
    {
        $query = GroupClass::query()
            ->with(['branch:id,name', 'coach:id,name,role', 'schedules'])
            ->withCount(['activeEnrollments', 'upcomingSessions']);

        $term = trim($this->request->string('search')->toString());

        if ($term !== '') {
            $query->whereRaw('lower(name) like ?', ['%'.addcslashes(mb_strtolower($term), '%_\\').'%']);
        }

        $status = $this->request->string('status')->toString();

        if ($status === 'active' || $status === 'inactive') {
            $query->where('is_active', $status === 'active');
        }

        $query
            ->when($this->request->integer('branch_id'), fn ($q, $id) => $q->where('branch_id', $id))
            ->when($this->request->integer('coach_id'), fn ($q, $id) => $q->where('coach_user_id', $id));

        AdminListing::applySort($query, $this->request, self::SORTABLE, 'name', 'asc');

        return $query
            ->paginate(AdminListing::perPage($this->request))
            ->withQueryString();
    }
}
