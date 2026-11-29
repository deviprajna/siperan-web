<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrganizationPosition;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationController extends Controller
{
    public function index(Request $request): View
    {
        $organizations = Organization::query()
            ->with('advisor')
            ->withCount('members')
            ->when($request->type, fn ($q, $type) => $q->where('type', $type))
            ->when($request->search, fn ($q, $search) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.organizations.index', compact('organizations'));
    }

    public function create(): View
    {
        $advisors = User::where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.organizations.create', compact('advisors'));
    }

    public function store(StoreOrganizationRequest $request): RedirectResponse
    {
        Organization::create($request->validated());

        return redirect()->route('admin.organizations.index')
            ->with('success', 'Organisasi berhasil ditambahkan.');
    }

    public function show(Organization $organization): View
    {
        $organization->load(['advisor', 'members.user']);

        return view('admin.organizations.show', compact('organization'));
    }

    public function edit(Organization $organization): View
    {
        $advisors = User::where('role', UserRole::Guru)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.organizations.edit', compact('organization', 'advisors'));
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization): RedirectResponse
    {
        $organization->update($request->validated());

        return redirect()->route('admin.organizations.index')
            ->with('success', 'Organisasi berhasil diperbarui.');
    }

    public function destroy(Organization $organization): RedirectResponse
    {
        if ($organization->bookings()->exists()) {
            return back()->with('error', 'Organisasi tidak dapat dihapus karena memiliki riwayat peminjaman.');
        }

        $organization->delete();

        return redirect()->route('admin.organizations.index')
            ->with('success', 'Organisasi berhasil dihapus.');
    }

    public function addMember(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'position' => ['required', 'string', Rule::enum(OrganizationPosition::class)],
            'period_start' => ['required', 'date'],
            'period_end' => ['nullable', 'date', 'after_or_equal:period_start'],
        ]);

        OrganizationMember::create([
            ...$validated,
            'organization_id' => $organization->id,
            'is_active' => true,
        ]);

        return redirect()->route('admin.organizations.show', $organization)
            ->with('success', 'Anggota berhasil ditambahkan.');
    }

    public function removeMember(Organization $organization, OrganizationMember $member): RedirectResponse
    {
        $member->delete();

        return redirect()->route('admin.organizations.show', $organization)
            ->with('success', 'Anggota berhasil dihapus.');
    }
}
