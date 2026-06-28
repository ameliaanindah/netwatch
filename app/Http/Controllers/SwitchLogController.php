<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SwitchLog;
use App\Models\SwitchModel;
use Carbon\Carbon;

class SwitchLogController extends Controller
{
    public function index(Request $request)
    {
        // Ambil semua switch untuk dropdown filter
        $switches = SwitchModel::orderBy('name')->get(['id', 'name', 'ip_address']);

        // Filter
        $switchId  = $request->input('switch_id');
        $dateFrom  = $request->input('date_from', Carbon::today()->subDays(6)->toDateString());
        $dateTo    = $request->input('date_to',   Carbon::today()->subDay()->toDateString());

        // Query log
        $query = SwitchLog::with('switch')
            ->whereBetween('checked_at', [
                Carbon::parse($dateFrom)->startOfDay(),
                Carbon::parse($dateTo)->endOfDay(),
            ])
            ->orderBy('checked_at', 'desc');

        if ($switchId) {
            $query->where('switch_id', $switchId);
        }

        $logs  = $query->paginate(50)->withQueryString();
        $total = $query->toBase()->getCountForPagination();

        // Statistik ringkas
        $statsQuery = SwitchLog::whereBetween('checked_at', [
            Carbon::parse($dateFrom)->startOfDay(),
            Carbon::parse($dateTo)->endOfDay(),
        ]);
        if ($switchId) $statsQuery->where('switch_id', $switchId);

        $totalLog  = $statsQuery->count();
        $totalUp   = (clone $statsQuery)->where('status', 'up')->count();
        $totalDown = (clone $statsQuery)->where('status', 'down')->count();

        return view('admin.log.index', compact(
            'switches', 'logs', 'switchId', 'dateFrom', 'dateTo',
            'totalLog', 'totalUp', 'totalDown'
        ));
    }

public function destroy(Request $request)
{
    $request->validate([
        'date_from'    => 'required|date',
        'date_to'      => 'required|date|after_or_equal:date_from',
        'switch_ids'   => 'nullable|array',
        'switch_ids.*' => 'exists:switches,id',
    ]);

    $query = SwitchLog::whereBetween('checked_at', [
        Carbon::parse($request->date_from)->startOfDay(),
        Carbon::parse($request->date_to)->endOfDay(),
    ]);

    // Jika switch_ids diisi dan tidak kosong → filter
    if (!empty($request->switch_ids)) {
        $query->whereIn('switch_id', $request->switch_ids);
    }

    $deleted = $query->delete();

    return response()->json([
        'success' => true,
        'deleted' => $deleted,
        'message' => $deleted . ' log berhasil dihapus.',
    ]);
}

public function destroyOld(Request $request)
{
    $request->validate([
        'switch_ids'   => 'nullable|array',
        'switch_ids.*' => 'exists:switches,id',
    ]);

    $query = SwitchLog::where('checked_at', '<', Carbon::today()->startOfDay());

    if (!empty($request->switch_ids)) {
        $query->whereIn('switch_id', $request->switch_ids);
    }

    $deleted = $query->delete();

    return response()->json([
        'success' => true,
        'deleted' => $deleted,
        'message' => $deleted . ' log lama berhasil dihapus.',
    ]);
}
}
