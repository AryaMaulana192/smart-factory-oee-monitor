#!/usr/bin/env python3
"""
Simulator sensor buat proyek monitoring OEE.

Script ini pura-puranya jadi sensor mesin, ngirim data JSON ke
POST /api/telemetry tiap 5 detik. Jalaninnya setelah server laravel nyala:

    python simulator/sensor_simulator.py

Berhentiin pakai Ctrl+C. Nggak perlu install library apa-apa,
cukup python bawaan aja.
"""

import json
import os
import random
import time
import urllib.error
import urllib.request

API_URL = os.environ.get("API_URL", "http://127.0.0.1:8000/api/telemetry")
API_KEY = os.environ.get("SENSOR_API_KEY", "kunci-sensor-lokal")
JEDA_DETIK = 5

# target_per_minute harus sama kayak yang ada di seeder
MESIN = [
    {"code": "MC-01", "target_per_minute": 12, "suhu_dasar": 68},
    {"code": "IM-02", "target_per_minute": 20, "suhu_dasar": 74},
    {"code": "PK-03", "target_per_minute": 30, "suhu_dasar": 55},
]

# status tiap mesin diingat, biar nggak ganti-ganti terlalu cepat
status_sekarang = {m["code"]: "RUNNING" for m in MESIN}


def tentukan_status(kode):
    sekarang = status_sekarang[kode]
    peluang = random.random()

    if sekarang == "RUNNING":
        if peluang < 0.04:
            status_sekarang[kode] = "DOWNTIME"
        elif peluang < 0.10:
            status_sekarang[kode] = "IDLE"
    elif sekarang == "IDLE":
        if peluang < 0.40:
            status_sekarang[kode] = "RUNNING"
    elif sekarang == "DOWNTIME":
        if peluang < 0.25:
            status_sekarang[kode] = "RUNNING"

    return status_sekarang[kode]


def buat_data(mesin):
    status = tentukan_status(mesin["code"])
    suhu = mesin["suhu_dasar"] + random.uniform(-4, 6)
    if status == "DOWNTIME":
        suhu += random.uniform(3, 10)

    good = 0
    reject = 0
    if status == "RUNNING":
        # target per 5 detik = target per menit dibagi 12
        target = mesin["target_per_minute"] / 12
        total = max(0, round(random.gauss(target, target * 0.25)))
        reject = 1 if total > 0 and random.random() < 0.08 else 0
        good = max(0, total - reject)

    return {
        "machine_code": mesin["code"],
        "status": status,
        "temperature": round(suhu, 1),
        "good_count": good,
        "reject_count": reject,
    }


def kirim(data):
    request = urllib.request.Request(
        API_URL,
        data=json.dumps(data).encode(),
        headers={
            "Content-Type": "application/json",
            "Accept": "application/json",
            "X-API-Key": API_KEY,
        },
        method="POST",
    )
    with urllib.request.urlopen(request, timeout=10) as response:
        return response.status


def main():
    print(f"simulator jalan, ngirim data ke {API_URL} tiap {JEDA_DETIK} detik")
    print("tekan Ctrl+C buat berhenti")
    try:
        while True:
            for mesin in MESIN:
                data = buat_data(mesin)
                try:
                    kode = kirim(data)
                    print(
                        f"{data['machine_code']} {data['status']:<8} "
                        f"suhu {data['temperature']}C good {data['good_count']} "
                        f"reject {data['reject_count']} -> {kode}", flush=True
                    )
                except urllib.error.URLError as error:
                    print(f"gagal ngirim data {data['machine_code']}: {error}")
                    print("server laravelnya udah jalan belum? coba cek php artisan serve")
            time.sleep(JEDA_DETIK)
    except KeyboardInterrupt:
        print("\nsimulator berhenti")


if __name__ == "__main__":
    main()
