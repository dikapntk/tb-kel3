# Laporan Pengujian Sistem — Sistem Antrean Puskesmas (Kelompok 3)

## D.1 Tabel 1: Kebutuhan ke Kriteria Lulus

| Kebutuhan (P9) | Skenario uji | Kriteria lulus |
| :--- | :--- | :--- |
| Pengguna dapat mengisi buku tamu / mengambil dan melihat antrean | Uji fungsional: `GET /`, `GET /health`, `POST /` (simpan, tampil, input kosong/invalid) | Semua 7 test case (F-01 s/d F-07) lulus |
| Melayani 100 pengguna bersamaan saat puncak (skenario 1.000 pengguna) | Load test k6: `1 -> 25 -> 50 -> 100 VU`, masing-masing durasi 1 menit | `p95 < 2 detik` pada `100 VU` |
| Jarang gagal saat menerima lonjakan beban puncak | Pengukuran `http_req_failed` saat load test k6 hingga `100 VU` | `error rate < 1%` |
| Selalu bisa diakses (`Uptime: 99,9%`) | Pemantauan UptimeRobot ke `/health` tiap 5 menit selama `>= 24 jam` | `uptime >= 99,9%` |
| Pulih cepat bila ada gangguan database | Hentikan container DB lokal 3 kali selama ±20 detik lalu nyalakan lagi, catat waktu pulih (`pantau.sh`) | Rata-rata waktu pulih (`MTTR`) `< 5 menit` |
