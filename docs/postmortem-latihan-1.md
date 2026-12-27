# Postmortem (latihan): /health gagal 1,6 menit
2026-12-27 · SEV-1 · status: draf · tanpa menyalahkan

## Ringkasan
Pada 27 Desember 2026 pukul 14:06:25 WIB, layanan utama aplikasi antrean puskesmas (`/`, `/tamu`, `/lambat`, dan `/health`) mengembalikan error `500/503` selama 1 menit 35 detik akibat terhentinya instance database PostgreSQL. Seluruh transaksi pengambilan dan pengecekan antrean pasien gagal diproses hingga database kembali aktif pada pukul 14:08:00 WIB.

## Dampak
- ~62 permintaan gagal (`5xx`), durasi gangguan `1,58 menit` (`95 detik`); terpakai `1,58` dari `216 menit` error budget bulanan (`0,73%`).

## Linimasa (WIB)
- `14:06:25`: Database `db` berhenti saat beban trafik 20 VU berjalan -> layanan utama mulai gagal (`HTTP 500/503`).
- `14:07:00`: Alert `error rate 5xx > 5%` berubah status menjadi **Firing** (`A = 0.660633`) -> IC membuka dasbor dan `docs/runbook.md`.
- `14:07:10`: IC menetapkan status **SEV-1** dan mengirim pemberitahuan awal insiden ke grup koordinasi tim.
- `14:07:20`: Tim Operasi menjalankan langkah cek cepat (`docker compose ps`), mendeteksi container `db` mati, dan menjalankan `docker compose start db`.
- `14:08:00`: Endpoint `/health` kembali menjawab `200 OK`, alert kembali ke status **Normal**, dan tim mengumumkan layanan pulih.

## Akar masalah dan faktor pendukung
- **Akar masalah:** Aplikasi bergantung pada satu instance database tunggal tanpa replika failover otomatis maupun mekanisme *retry* koneksi, sehingga ketika proses database terhenti seluruh permintaan langsung gagal dengan error `SQLSTATE` / `500`.
- **Faktor pendukung:** Belum adanya *health check* otomatis tingkat orkestrator untuk me-restart container `db` secara mandiri saat berhenti mendadak, serta langkah runbook awal belum mencantumkan perintah pengecekan status container secara langsung.

## Yang berjalan baik / kurang / beruntung
- **Yang berjalan baik:** Alert otomatis menyala (*Firing*) hanya dalam `35 detik` sejak gangguan dimulai, dan prosedur runbook memandu tim Operasi memulihkan layanan dalam waktu `55 detik`.
- **Yang kurang:** Endpoint `/health` langsung melaporkan `503` saat DB mati, yang pada lingkungan PaaS berisiko memicu restart berulang pada container aplikasi web.
- **Yang beruntung:** Latihan gangguan berlangsung singkat (`1,58 menit`) sehingga konsumsi error budget bulanan masih di bawah `1%` (`0,73%`).

## Tindak lanjut

| Tindakan | Pemilik | Tenggat |
| :--- | :--- | :--- |
| Menambahkan `restart: unless-stopped` dan `healthcheck` otomatis pada layanan database di konfigurasi deployment | Moh Andika Fajar M | 2027-01-03 |
| Memisahkan endpoint liveness (`/healthz`) dari readiness (`/health`) agar PaaS tidak me-restart aplikasi saat DB terganggu | Pankrasius Jaya | 2027-01-05 |
| Memperbarui langkah cek cepat di `docs/runbook.md` agar mencakup verifikasi log database dan status koneksi Neon | Moh Andika Fajar M | 2027-01-03 |
