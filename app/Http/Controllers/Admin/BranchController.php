<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBranchRequest;
use App\Http\Requests\Admin\UpdateBranchRequest;
use App\Models\Branch;
use App\Queries\BranchIndexQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Branch::class);

        return view('admin.branches.index', [
            'branches' => (new BranchIndexQuery($request))->paginate(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Branch::class);

        return view('admin.branches.create');
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $branch = Branch::query()->create($request->validated());

        return redirect()
            ->route('admin.branches.show', $branch)
            ->with('success', 'Branch created successfully.');
    }

    public function show(Branch $branch): View
    {
        $this->authorize('view', $branch);

        $branch->loadCount(['clients', 'coaches', 'trainingSessions']);
        $branch->load(['coaches' => fn ($query) => $query->orderBy('name')->select('users.id', 'name', 'role')]);

        return view('admin.branches.show', [
            'branch' => $branch,
        ]);
    }

    public function edit(Branch $branch): View
    {
        $this->authorize('update', $branch);

        return view('admin.branches.edit', [
            'branch' => $branch,
        ]);
    }

    public function update(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $branch->update($request->validated());

        return redirect()
            ->route('admin.branches.show', $branch)
            ->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $this->authorize('delete', $branch);

        if (! $branch->canBeDeleted()) {
            return back()->with('error', 'This branch cannot be deleted because clients, coaches, or sessions are linked to it. Deactivate it instead.');
        }

        $branch->delete();

        return redirect()
            ->route('admin.branches.index')
            ->with('success', 'Branch deleted successfully.');
    }

    public function activate(Branch $branch): RedirectResponse
    {
        $this->authorize('update', $branch);

        $branch->update(['is_active' => true]);

        return back()->with('success', 'Branch activated successfully.');
    }

    public function deactivate(Branch $branch): RedirectResponse
    {
        $this->authorize('update', $branch);

        $branch->update(['is_active' => false]);

        return back()->with('success', 'Branch deactivated successfully.');
    }
}
