<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Http\Request;

class LocationsController extends Controller
{
    public function index()
    {
        $locations = Location::withCount('switches')
            ->orderBy('building')->orderBy('floor')->orderBy('room')
            ->get();

        return view('admin.location.create', compact('locations'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'building'    => 'required|string|max:100',
            'floor'       => 'nullable|string|max:50',
            'room'        => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
        ], [
            'building.required' => 'Nama gedung wajib diisi.',
            'room.required'     => 'Ruangan wajib diisi.',
        ]);

        $exists = Location::where('building', $request->building)
            ->where('floor', $request->floor)
            ->where('room',  $request->room)
            ->exists();

        if ($exists) {
            return redirect()->route('admin.location.index')
                ->with('error', 'Lokasi dengan gedung, lantai, dan ruangan yang sama sudah terdaftar.');
        }

        Location::create($request->only('building', 'floor', 'room', 'description'));

        return redirect()->route('admin.location.index')
            ->with('success', "Lokasi {$request->building} – {$request->room} berhasil ditambahkan.");
    }

public function update(Request $request, $id)
{
    $request->validate([
        'building'    => 'required|string|max:100',
        'floor'       => 'nullable|string|max:50',
        'room'        => 'required|string|max:100',
        'description' => 'nullable|string|max:500',
    ], [
        'building.required' => 'Nama Gedung wajib diisi. Lokasi tidak tersimpan.',
        'room.required'     => 'Ruangan wajib diisi.',
    ]);

    $location = Location::findOrFail($id);
    $location->update($request->only('building', 'floor', 'room', 'description'));

    return response()->json([
        'message'  => "Lokasi {$location->building} – {$location->room} berhasil diperbarui.",
        'location' => $location,
    ]);
}

    // AJAX: dipanggil dari modal tambah lokasi di halaman switch
    public function storeAjax(Request $request)
    {
        $request->validate([
            'building' => 'required|string|max:100',
            'floor'    => 'nullable|string|max:50',
            'room'     => 'required|string|max:100',
        ]);

        $existing = Location::where('building', $request->building)
            ->where('floor', $request->floor)
            ->where('room',  $request->room)
            ->first();

        if ($existing) {
            return response()->json([
                'message'  => 'Lokasi sudah ada.',
                'location' => $existing,
            ], 409);
        }

        $location = Location::create($request->only('building', 'floor', 'room'));

        $location->label = collect([$location->building, $location->floor, $location->room])
            ->filter()->implode(' – ');

        return response()->json($location, 201);
    }

    // ── Export CSV ────────────────────────────────────────────
    public function exportCsv()
    {
        $locations = Location::withCount('switches')->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data_lokasi_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($locations) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Gedung', 'Lantai', 'Ruangan', 'Deskripsi', 'Jumlah Switch', 'Dibuat']);

            foreach ($locations as $i => $loc) {
                fputcsv($file, [
                    $i + 1,
                    $loc->building,
                    $loc->floor       ?? '-',
                    $loc->room,
                    $loc->description ?? '-',
                    $loc->switches_count,
                    optional($loc->created_at)->format('Y-m-d H:i:s') ?? '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Export SQL ────────────────────────────────────────────
    public function exportSql()
    {
        $locations = Location::withCount('switches')->get();

        $lines   = [];
        $lines[] = "-- Export Data Lokasi";
        $lines[] = "-- Generated: " . now()->toDateTimeString();
        $lines[] = "-- NetWatch v1.0.0";
        $lines[] = "";
        $lines[] = "INSERT INTO locations (building, floor, room, description, created_at) VALUES";

        $rows = [];
        foreach ($locations as $loc) {
            $building    = addslashes($loc->building);
            $floor       = addslashes($loc->floor       ?? '');
            $room        = addslashes($loc->room);
            $description = addslashes($loc->description ?? '');
            $createdAt   = optional($loc->created_at)->format('Y-m-d H:i:s');

            $rows[] = "('{$building}', '{$floor}', '{$room}', '{$description}', "
                    . ($createdAt ? "'{$createdAt}'" : "NULL") . ")";
        }

        $lines[] = implode(",\n", $rows) . ";";

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/plain',
            'Content-Disposition' => 'attachment; filename="data_lokasi_' . now()->format('Ymd_His') . '.sql"',
        ]);
    }
}
