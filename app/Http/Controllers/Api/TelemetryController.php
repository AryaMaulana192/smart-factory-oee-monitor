<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Machine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TelemetryController extends Controller
{
    // terima data dari simulator / sensor, contoh body:
    // {"machine_code":"MC-01","status":"RUNNING","temperature":72.5,"good_count":1,"reject_count":0}
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'machine_code' => ['required', 'string', 'exists:machines,code'],
            'status' => ['required', 'in:RUNNING,IDLE,DOWNTIME'],
            'temperature' => ['required', 'numeric', 'min:0', 'max:200'],
            'good_count' => ['required', 'integer', 'min:0'],
            'reject_count' => ['required', 'integer', 'min:0'],
        ]);

        $machine = Machine::where('code', $data['machine_code'])->firstOrFail();

        $log = DB::transaction(function () use ($machine, $data) {
            $log = $machine->telemetryLogs()->create([
                'status' => $data['status'],
                'temperature' => $data['temperature'],
                'good_count' => $data['good_count'],
                'reject_count' => $data['reject_count'],
                'recorded_at' => now(),
            ]);

            $machine->update([
                'status' => $data['status'],
                'current_temperature' => $data['temperature'],
            ]);

            $downtimeTerbuka = $machine->downtimeLogs()
                ->whereNull('ended_at')
                ->latest('started_at')
                ->first();

            // mesin baru berhenti -> catat downtime baru, alasannya diisi operator nanti
            if ($data['status'] === 'DOWNTIME' && ! $downtimeTerbuka) {
                $machine->downtimeLogs()->create([
                    'reason' => 'belum diisi operator',
                    'started_at' => now(),
                ]);
            }

            // mesin jalan lagi -> downtime yang terbuka ditutup
            if ($data['status'] !== 'DOWNTIME' && $downtimeTerbuka) {
                $downtimeTerbuka->update(['ended_at' => now()]);
            }

            return $log;
        });

        return response()->json([
            'message' => 'data masuk',
            'machine_code' => $machine->code,
            'status' => $log->status,
            'recorded_at' => $log->recorded_at->toDateTimeString(),
        ], 201);
    }
}
