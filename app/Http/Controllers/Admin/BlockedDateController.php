<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBlockedDateRequest;
use App\Http\Requests\UpdateBlockedDateRequest;
use App\Models\BlockedDate;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlockedDateController extends Controller
{
    public function index(Request $request): View
    {
        $blockedDates = BlockedDate::query()
            ->with('room')
            ->when($request->room_id, fn ($q, $roomId) => $q->where('room_id', $roomId))
            ->orderByDesc('start_date')
            ->paginate(15)
            ->withQueryString();

        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.blocked-dates.index', compact('blockedDates', 'rooms'));
    }

    public function create(): View
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.blocked-dates.create', compact('rooms'));
    }

    public function store(StoreBlockedDateRequest $request): RedirectResponse
    {
        BlockedDate::create($request->validated());

        return redirect()->route('admin.blocked-dates.index')
            ->with('success', 'Tanggal blokir berhasil ditambahkan.');
    }

    public function edit(BlockedDate $blockedDate): View
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.blocked-dates.edit', compact('blockedDate', 'rooms'));
    }

    public function update(UpdateBlockedDateRequest $request, BlockedDate $blockedDate): RedirectResponse
    {
        $blockedDate->update($request->validated());

        return redirect()->route('admin.blocked-dates.index')
            ->with('success', 'Tanggal blokir berhasil diperbarui.');
    }

    public function destroy(BlockedDate $blockedDate): RedirectResponse
    {
        $blockedDate->delete();

        return redirect()->route('admin.blocked-dates.index')
            ->with('success', 'Tanggal blokir berhasil dihapus.');
    }
}
