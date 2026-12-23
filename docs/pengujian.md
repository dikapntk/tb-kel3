# Laporan Pengujian Sistem — Sistem Antrean Puskesmas (Kelompok 3)

## D.1 Tabel 1: Kebutuhan ke Kriteria Lulus

| Kebutuhan (P9) | Skenario uji | Kriteria lulus |
| :--- | :--- | :--- |
| Pengguna dapat mengisi buku tamu / mengambil dan melihat antrean | Uji fungsional: `GET /`, `GET /health`, `POST /` (simpan, tampil, input kosong/invalid) | Semua 7 test case (F-01 s/d F-07) lulus |
| Melayani 100 pengguna bersamaan saat puncak (skenario 1.000 pengguna) | Load test k6: `1 -> 25 -> 50 -> 100 VU`, masing-masing durasi 1 menit | `p95 < 2 detik` pada `100 VU` |
| Jarang gagal saat menerima lonjakan beban puncak | Pengukuran `http_req_failed` saat load test k6 hingga `100 VU` | `error rate < 1%` |
| Selalu bisa diakses (`Uptime: 99,9%`) | Pemantauan UptimeRobot ke `/health` tiap 5 menit selama `>= 24 jam` | `uptime >= 99,9%` |
| Pulih cepat bila ada gangguan database | Hentikan container DB lokal 3 kali selama ±20 detik lalu nyalakan lagi, catat waktu pulih (`pantau.sh`) | Rata-rata waktu pulih (`MTTR`) `< 5 menit` |

## D.2 & D.3 Tabel 2: Hasil Uji Fungsional

| ID | Skenario | Input / Request | Hasil Diharapkan | Hasil Aktual | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| F-01 | Buka halaman utama | `GET /` | `200 OK`, daftar tampil | `200` | Lulus |
| F-02 | Simpan nama valid | `POST /tamu` (`nama=Ani`) | `302` redirect, `Ani` muncul | `302`, `Ani` muncul | Lulus |
| F-03 | Tolak nama kosong | `POST /tamu` (`nama=`) | `400 Bad Request` | `400` | Lulus |
| F-04 | Tolak tipe input array | `POST /tamu` (`nama[]=x`) | `400 Bad Request` | Sebelum: `500` (`TypeError`); Sesudah: `400` | Gagal; lulus setelah PR perbaikan |
| F-05 | Akses rute tidak ada | `GET /tidak-ada` | `404 Not Found` | `404` | Lulus |
| F-06 | Cek health normal | `GET /health` (DB hidup) | `200 OK`, `{"status":"ok","db":"ok"}` | `200`, `{"status":"ok","db":"ok"}` | Lulus |
| F-07 | Cek health saat DB mati | `GET /health` (DB stop lokal) | `503 Service Unavailable`, `db: gagal` | `503`, `{"status":"error","db":"gagal"}` | Lulus |
