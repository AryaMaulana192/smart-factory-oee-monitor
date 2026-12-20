<?php

namespace App\Services;

use App\Models\Machine;

/**
 * Hitungan OEE versi sederhana buat belajar.
 *
 * Datanya diambil dari telemetry_logs hari ini. Simulator ngirim data
 * tiap 5 detik, jadi 1 baris log dianggap mewakili 5 detik.
 *
 * availability = data RUNNING / semua data masuk
 * performance  = rata-rata output per data RUNNING dibanding target per 5 detik
 * quality      = good_count / (good_count + reject_count)
 * OEE          = availability x performance x quality
 */
class OeeCalculatorService
{
    public function hitungUntukMesin(Machine $machine): array
    {
        $logHariIni = $machine->telemetryLogs()->whereDate('recorded_at', today());

        $totalData = (clone $logHariIni)->count();
        $dataRunning = (clone $logHariIni)->where('status', 'RUNNING')->count();
        $totalGood = (int) (clone $logHariIni)->sum('good_count');
        $totalReject = (int) (clone $logHariIni)->sum('reject_count');
        $totalOutput = $totalGood + $totalReject;

        $availability = $totalData > 0 ? $dataRunning / $totalData * 100 : 0;
        $quality = $totalOutput > 0 ? $totalGood / $totalOutput * 100 : 0;

        // target per menit diubah jadi target per 5 detik, soalnya data masuk tiap 5 detik
        $targetPerData = $machine->target_per_minute / 12;
        $rataOutput = $dataRunning > 0 ? $totalOutput / $dataRunning : 0;
        $performance = $targetPerData > 0
            ? min(100, $rataOutput / $targetPerData * 100)
            : 0;

        $oee = $availability * $performance * $quality / 10000;

        return [
            'availability' => round($availability, 1),
            'performance' => round($performance, 1),
            'quality' => round($quality, 1),
            'oee' => round($oee, 1),
            'total_good' => $totalGood,
            'total_reject' => $totalReject,
            'total_data' => $totalData,
        ];
    }

    public function ringkasan(): array
    {
        $mesin = Machine::orderBy('id')->get()->map(function (Machine $machine) {
            return [
                'code' => $machine->code,
                'name' => $machine->name,
                'status' => $machine->status,
                'current_temperature' => $machine->current_temperature,
                'target_per_minute' => $machine->target_per_minute,
            ] + $this->hitungUntukMesin($machine);
        });

        $rata = fn (string $kolom) => $mesin->isEmpty()
            ? 0
            : round($mesin->avg($kolom), 1);

        return [
            'overall' => [
                'availability' => $rata('availability'),
                'performance' => $rata('performance'),
                'quality' => $rata('quality'),
                'oee' => $rata('oee'),
            ],
            'machines' => $mesin->values(),
        ];
    }
}
