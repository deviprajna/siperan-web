<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClassScheduleRequest;
use App\Http\Requests\UpdateClassScheduleRequest;
use App\Models\ClassSchedule;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $schedules = ClassSchedule::query()
            ->with('room')
            ->when($request->room_id, fn ($q, $roomId) => $q->where('room_id', $roomId))
            ->when($request->day, fn ($q, $day) => $q->where('day_of_week', $day))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate(20)
            ->withQueryString();

        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.class-schedules.index', compact('schedules', 'rooms'));
    }

    public function create(): View
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.class-schedules.create', compact('rooms'));
    }

    public function store(StoreClassScheduleRequest $request): RedirectResponse
    {
        ClassSchedule::create($request->validated());

        return redirect()->route('admin.class-schedules.index')
            ->with('success', 'Jadwal pelajaran berhasil ditambahkan.');
    }

    public function edit(ClassSchedule $classSchedule): View
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.class-schedules.edit', compact('classSchedule', 'rooms'));
    }

    public function update(UpdateClassScheduleRequest $request, ClassSchedule $classSchedule): RedirectResponse
    {
        $classSchedule->update($request->validated());

        return redirect()->route('admin.class-schedules.index')
            ->with('success', 'Jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(ClassSchedule $classSchedule): RedirectResponse
    {
        $classSchedule->delete();

        return redirect()->route('admin.class-schedules.index')
            ->with('success', 'Jadwal pelajaran berhasil dihapus.');
    }
}
