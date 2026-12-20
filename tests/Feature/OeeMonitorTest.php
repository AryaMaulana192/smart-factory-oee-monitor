<?php

namespace Tests\Feature;

use App\Models\Machine;
use Database\Seeders\MachineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OeeMonitorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sensor.api_key' => 'kunci-test']);
        $this->seed(MachineSeeder::class);
    }

    public function test_data_sensor_tanpa_api_key_ditolak(): void
    {
        $this->postJson('/api/telemetry', [
            'machine_code' => 'MC-01',
            'status' => 'RUNNING',
            'temperature' => 70,
            'good_count' => 1,
            'reject_count' => 0,
        ])->assertUnauthorized();
    }

    public function test_data_sensor_masuk_dan_status_mesin_berubah(): void
    {
        $this->withHeader('X-API-Key', 'kunci-test')
            ->postJson('/api/telemetry', [
                'machine_code' => 'MC-01',
                'status' => 'RUNNING',
                'temperature' => 72.5,
                'good_count' => 1,
                'reject_count' => 0,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('telemetry_logs', [
            'status' => 'RUNNING',
            'good_count' => 1,
        ]);
        $this->assertSame('RUNNING', Machine::where('code', 'MC-01')->value('status'));
    }

    public function test_downtime_tercatat_lalu_tertutup_saat_mesin_jalan_lagi(): void
    {
        $kirim = fn (string $status) => $this->withHeader('X-API-Key', 'kunci-test')
            ->postJson('/api/telemetry', [
                'machine_code' => 'IM-02',
                'status' => $status,
                'temperature' => 80,
                'good_count' => 0,
                'reject_count' => 0,
            ]);

        $kirim('DOWNTIME')->assertCreated();
        $this->assertDatabaseHas('downtime_logs', ['reason' => 'belum diisi operator', 'ended_at' => null]);

        $kirim('RUNNING')->assertCreated();
        $this->assertDatabaseMissing('downtime_logs', ['ended_at' => null]);
    }

    public function test_api_dashboard_ngasih_ringkasan_oee(): void
    {
        $this->withHeader('X-API-Key', 'kunci-test')
            ->postJson('/api/telemetry', [
                'machine_code' => 'PK-03',
                'status' => 'RUNNING',
                'temperature' => 55,
                'good_count' => 2,
                'reject_count' => 0,
            ])
            ->assertCreated();

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'overall' => ['availability', 'performance', 'quality', 'oee'],
                'machines',
                'downtime',
                'temperature_chart',
            ]);
    }

    public function test_operator_bisa_ngisi_alasan_downtime(): void
    {
        $machine = Machine::where('code', 'MC-01')->first();
        $downtime = $machine->downtimeLogs()->create([
            'reason' => 'belum diisi operator',
            'started_at' => now(),
        ]);

        $this->post("/downtime/{$downtime->id}/reason", [
            'reason' => 'mata bor tumpul, lagi diganti',
        ])->assertRedirect();

        $this->assertSame('mata bor tumpul, lagi diganti', $downtime->fresh()->reason);
    }

    public function test_export_csv_bisa_didownload(): void
    {
        $this->get('/export/csv')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
