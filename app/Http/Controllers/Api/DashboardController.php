<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DowntimeLog;
use App\Models\Machine;
use App\Services\OeeCalculatorService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    // data buat dashboard, dipanggil dari javascript tiap 5 detik
    public function index(OeeCalculatorService $oee): JsonResponse
    {
        $ringkasan = $oee->ringkasan();

        $downtime = DowntimeLog::with('machine')
            ->latest('started_at')
            ->limit(10)
            ->get()
            ->map(fn (DowntimeLog $log) => [
                'id' => $log->id,
                'machine_code' => $log->machine->code,
                'machine_name' => $log->machine->name,
                'reason' => $log->reason,
                'started_at' => $log->started_at->format('d-m-Y H:i:s'),
                'ended_at' => $log->ended_at?->format('H:i:s'),
            ]);

        // suhu 20 data terakhir tiap mesin buat grafik
        $grafikSuhu = Machine::orderBy('id')->get()->map(function (Machine $machine) {
            $logs = $machine->telemetryLogs()
                ->latest('recorded_at')
                ->limit(20)
                ->get()
                ->reverse()
                ->values();

            return [
                'code' => $machine->code,
                'labels' => $logs->map(fn ($log) => $log->recorded_at->format('H:i:s')),
                'temperatures' => $logs->map(fn ($log) => (float) $log->temperature),
            ];
        });

        return response()->json($ringkasan + [
            'downtime' => $downtime,
            'temperature_chart' => $grafikSuhu,
            'updated_at' => now()->format('H:i:s'),
        ]);
    }
}
