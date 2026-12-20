# smart-factory-oee-monitor

Halo, ini proyek belajar saya buat bikin dashboard monitoring mesin pakai Laravel.
Ceritanya ada 3 mesin di pabrik, terus kita mau lihat mesinnya lagi jalan, diam,
atau berhenti, suhunya berapa, sama hasil produksinya bagus atau banyak yang reject.
Dari data itu dihitung skor OEE-nya.

Datanya belum dari mesin beneran ya, masih simulasi pakai script python
yang ngirim data tiap 5 detik, pura-puranya jadi sensor.

![dashboard monitoring OEE](docs/dashboard.png)

## isinya apa aja

- dashboard buat lihat OEE keseluruhan sama per mesin, update sendiri tiap 5 detik
- 3 mesin contoh: CNC Milling (MC-01), Injection Molding (IM-02), Packaging Line (PK-03)
- grafik suhu mesin
- kalau mesin statusnya DOWNTIME, otomatis kecatat di riwayat downtime,
  nanti operator bisa ngisi alasannya dari dashboard
- download laporan produksi hari ini jadi file CSV
- endpoint API buat terima data sensor, dilindungi API key

## cara jalanin di laptop

Yang perlu disiapin: PHP, Composer, sama database. Saya jalaninnya pakai
Laragon di Windows, tapi pakai XAMPP atau yang lain juga bisa.

```bash
git clone https://github.com/AryaMaulana192/smart-factory-oee-monitor.git
cd smart-factory-oee-monitor
composer install
cp .env.example .env
php artisan key:generate
```

Di Windows perintah copy-nya `copy .env.example .env` ya.

Terus buka file `.env`, atur databasenya. Kalau pakai MySQL dari Laragon,
bikin dulu database namanya `smart_factory_oee`, habis itu isi bagian ini:

```env
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=smart_factory_oee
DB_USERNAME=root
DB_PASSWORD=
```

Kalau mau yang paling cepet, pakai sqlite aja juga bisa, tinggal
`DB_CONNECTION=sqlite` dan baris DB yang lain dikosongin/dihapus.

Jangan lupa isi juga API key buat sensornya, bebas mau diisi apa,
yang penting sama kayak yang dipakai simulator:

```env
SENSOR_API_KEY=kunci-sensor-lokal
```

Habis itu bikin tabelnya sekalian isi data 3 mesin, terus jalanin servernya:

```bash
php artisan migrate --seed
php artisan serve
```

Buka http://127.0.0.1:8000 di browser. Dashboardnya masih kosong soalnya
belum ada data masuk, itu normal.

Terakhir jalanin simulatornya di terminal lain (terminal servernya jangan ditutup):

```bash
python simulator/sensor_simulator.py
```

Kalau di laptop python-nya pakai perintah `py`, tinggal ganti jadi
`py simulator/sensor_simulator.py`. Nanti dashboardnya mulai keisi sendiri.
Berhentiin simulator pakai Ctrl+C.

## endpoint API-nya

Kirim data sensor (wajib bawa header `X-API-Key`):

```http
POST /api/telemetry
X-API-Key: kunci-sensor-lokal
Content-Type: application/json

{
  "machine_code": "MC-01",
  "status": "RUNNING",
  "temperature": 72.5,
  "good_count": 1,
  "reject_count": 0
}
```

Status yang diterima cuma `RUNNING`, `IDLE`, sama `DOWNTIME`.

Ambil ringkasan buat dashboard:

```http
GET /api/dashboard
```

## hitungan OEE-nya gimana

Ini versi sederhana buat belajar, datanya diambil dari data yang masuk hari ini.
Karena simulator ngirim tiap 5 detik, 1 baris data dianggap mewakili 5 detik.

- availability = jumlah data RUNNING dibagi semua data masuk
- performance = rata-rata output pas mesin jalan, dibanding target mesin per 5 detik
- quality = produk bagus dibagi semua produk (bagus + reject)
- OEE = availability x performance x quality

Di dashboard warnanya hijau kalau 85% ke atas, kuning kalau 60-85%,
merah kalau di bawah 60%.

## struktur folder yang penting

```
app/Http/Controllers/Api/TelemetryController.php   terima data sensor
app/Http/Controllers/Api/DashboardController.php   data ringkasan buat dashboard
app/Http/Middleware/VerifySensorApiKey.php         ngecek API key sensor
app/Models/                                        Machine, TelemetryLog, DowntimeLog
app/Services/OeeCalculatorService.php              hitungan OEE-nya di sini
database/migrations/                               skema 3 tabel inti
database/seeders/MachineSeeder.php                 data awal 3 mesin
resources/views/dashboard.blade.php                tampilan dashboard
routes/api.php                                     route API
simulator/sensor_simulator.py                      script pengirim data simulasi
```

Tabelnya ada 3: `machines` buat data mesinnya, `telemetry_logs` buat riwayat
data sensor yang masuk, sama `downtime_logs` buat catatan mesin berhenti.

## catatan

File `.env` jangan sampai ikut ke-upload ke github, soalnya isinya
pengaturan lokal sama API key. Di `.gitignore` udah saya pastiin `.env` masuk,
jadi harusnya aman. Yang di-upload cukup `.env.example` aja buat contoh.
