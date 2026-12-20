<?php

namespace App\Http\Controllers;

use App\Models\DowntimeLog;
use App\Models\TelemetryLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard');
    }

    // operator ngisi alasan mesin berhenti dari form di dashboard
    public function updateDowntimeReason(Request $request, DowntimeLog $downtime): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $downtime->update(['reason' => $data['reason']]);

        return back()->with('sukses', 'Alasan downtime kesimpan.');
    }

    // download laporan data hari ini jadi file csv, bisa dibuka di excel
    public function exportCsv(): StreamedResponse
    {
        $namaFile = 'laporan-produksi-'.today()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['waktu', 'kode_mesin', 'nama_mesin', 'status', 'suhu', 'good_count', 'reject_count']);

            TelemetryLog::with('machine')
                ->whereDate('recorded_at', today())
                ->orderBy('recorded_at')
                ->chunk(500, function ($logs) use ($out) {
                    foreach ($logs as $log) {
                        fputcsv($out, [
                            $log->recorded_at->format('Y-m-d H:i:s'),
                            $log->machine->code,
                            $log->machine->name,
                            $log->status,
                            $log->temperature,
                            $log->good_count,
                            $log->reject_count,
                        ]);
                    }
                });

            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv']);
    }
}
