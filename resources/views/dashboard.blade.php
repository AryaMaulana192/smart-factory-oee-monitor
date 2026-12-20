<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Monitoring OEE Mesin</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; background: #10151d; color: #e8edf3; margin: 0; padding: 20px; }
        .wrap { max-width: 1100px; margin: 0 auto; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        .kecil { color: #93a1b3; font-size: 13px; }
        .baris { display: flex; gap: 14px; flex-wrap: wrap; margin-top: 16px; }
        .kartu { background: #1a2230; border: 1px solid #2a3648; border-radius: 10px; padding: 16px; flex: 1; min-width: 200px; }
        .kartu .judul { color: #93a1b3; font-size: 13px; }
        .kartu .angka { font-size: 34px; font-weight: bold; margin-top: 6px; }
        .hijau { color: #3ecf6e; } .kuning { color: #f5c542; } .merah { color: #f0564f; }
        .status { display: inline-block; padding: 2px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .RUNNING { background: #123d22; color: #3ecf6e; }
        .IDLE { background: #3d3412; color: #f5c542; }
        .DOWNTIME { background: #3d1712; color: #f0564f; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #2a3648; }
        th { color: #93a1b3; }
        input[type=text] { background: #10151d; border: 1px solid #2a3648; color: #e8edf3; border-radius: 6px; padding: 6px 8px; }
        button, .tombol { background: #2563eb; color: #fff; border: 0; border-radius: 6px; padding: 7px 14px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .sukses { background: #123d22; color: #3ecf6e; padding: 10px 14px; border-radius: 8px; margin-top: 14px; }
        canvas { max-height: 280px; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Monitoring OEE Mesin</h1>
    <div class="kecil">
        datanya masih simulasi dari script python, bukan dari mesin beneran.
        terakhir update: <span id="updated">-</span>
    </div>

    @if (session('sukses'))
        <div class="sukses">{{ session('sukses') }}</div>
    @endif

    <div class="baris">
        <div class="kartu"><div class="judul">OEE keseluruhan</div><div class="angka" id="oee">-</div></div>
        <div class="kartu"><div class="judul">Availability</div><div class="angka" id="availability">-</div></div>
        <div class="kartu"><div class="judul">Performance</div><div class="angka" id="performance">-</div></div>
        <div class="kartu"><div class="judul">Quality</div><div class="angka" id="quality">-</div></div>
    </div>

    <div class="baris" id="mesin"></div>

    <div class="kartu" style="margin-top:14px">
        <div class="judul">Grafik suhu mesin</div>
        <canvas id="grafikSuhu"></canvas>
    </div>

    <div class="kartu" style="margin-top:14px">
        <div style="display:flex; justify-content:space-between; align-items:center">
            <div class="judul">Riwayat downtime terakhir</div>
            <a class="tombol" href="{{ route('export.csv') }}">Download laporan CSV hari ini</a>
        </div>
        <table>
            <thead>
                <tr><th>Mesin</th><th>Mulai</th><th>Selesai</th><th>Alasan</th></tr>
            </thead>
            <tbody id="downtime">
                <tr><td colspan="4" class="kecil">belum ada data, jalanin simulatornya dulu ya</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    const csrf = '{{ csrf_token() }}';
    let chart = null;

    function warna(nilai) {
        if (nilai >= 85) return 'hijau';
        if (nilai >= 60) return 'kuning';
        return 'merah';
    }

    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    async function ambilData() {
        const res = await fetch('/api/dashboard');
        const data = await res.json();

        document.getElementById('updated').textContent = data.updated_at;

        for (const kolom of ['oee', 'availability', 'performance', 'quality']) {
            const el = document.getElementById(kolom);
            el.textContent = data.overall[kolom] + '%';
            el.className = 'angka ' + warna(data.overall[kolom]);
        }

        document.getElementById('mesin').innerHTML = data.machines.map(m => `
            <div class="kartu">
                <div class="judul">${escapeHtml(m.code)} - ${escapeHtml(m.name)}</div>
                <div style="margin:8px 0"><span class="status ${escapeHtml(m.status)}">${escapeHtml(m.status)}</span></div>
                <div class="angka ${warna(m.oee)}" style="font-size:28px">${m.oee}%</div>
                <div class="kecil">OEE hari ini</div>
                <div style="margin-top:10px; font-size:14px">
                    suhu: ${m.current_temperature ?? '-'} &deg;C<br>
                    produk bagus: ${m.total_good}<br>
                    produk reject: ${m.total_reject}<br>
                    target: ${m.target_per_minute} pcs/menit
                </div>
            </div>
        `).join('');

        const tbody = document.getElementById('downtime');
        if (data.downtime.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="kecil">belum ada downtime tercatat</td></tr>';
        } else {
            tbody.innerHTML = data.downtime.map(d => `
                <tr>
                    <td>${escapeHtml(d.machine_code)} - ${escapeHtml(d.machine_name)}</td>
                    <td>${escapeHtml(d.started_at)}</td>
                    <td>${d.ended_at ? escapeHtml(d.ended_at) : '<span class="merah">masih berhenti</span>'}</td>
                    <td>
                        ${d.ended_at
                            ? escapeHtml(d.reason)
                            : `<form method="POST" action="/downtime/${d.id}/reason" style="display:flex; gap:6px">
                                   <input type="hidden" name="_token" value="${csrf}">
                                   <input type="text" name="reason" value="${escapeHtml(d.reason)}" required>
                                   <button type="submit">Simpan</button>
                               </form>`}
                    </td>
                </tr>
            `).join('');
        }

        const warnaGaris = ['#3ecf6e', '#f5c542', '#4fa3f5'];
        const datasets = data.temperature_chart.map((g, i) => ({
            label: g.code,
            data: g.temperatures,
            borderColor: warnaGaris[i % warnaGaris.length],
            tension: 0.3,
        }));
        const labels = data.temperature_chart[0]?.labels ?? [];

        if (chart) {
            chart.data.labels = labels;
            chart.data.datasets = datasets;
            chart.update();
        } else {
            chart = new Chart(document.getElementById('grafikSuhu'), {
                type: 'line',
                data: { labels, datasets },
                options: {
                    scales: {
                        x: { ticks: { color: '#93a1b3', maxTicksLimit: 6 }, grid: { color: '#2a3648' } },
                        y: { ticks: { color: '#93a1b3' }, grid: { color: '#2a3648' } },
                    },
                    plugins: { legend: { labels: { color: '#e8edf3' } } },
                },
            });
        }
    }

    ambilData();
    setInterval(ambilData, 5000);
</script>
</body>
</html>
