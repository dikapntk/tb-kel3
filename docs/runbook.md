# Runbook · Alert: error rate 5xx > 5% (pending 0 s)
Pemilik: Kelompok 3 (Sistem Antrean Puskesmas) · Diperbarui: 2026-12-27
Grafana: Alerting > Alert rules > tb-kel3 > error rate 5xx > 5%

## 1. Gejala dan dasbor
- Alert Pending lalu Firing; `/health` menjawab `503`; halaman `/` menjawab `500`
- Uji kelompok (D.2): `db` mati `13:59:25` -> Pending `0 s` (`Pending period: 0s`) -> Firing `35 s` (`14:00:00`)

## 2. Cek cepat (<= 5 menit)
```bash
curl -s -o /dev/null -w "%{http_code}\n" \$URL/health
docker compose ps                     # lab: db Up (healthy)?
docker compose logs app --tail 20     # lab: PHP Fatal error / SQLSTATE?
```
- Production (Railway / Neon): cek tab **Deployments / Logs** di Railway dan status compute di Neon Console; cek apakah ada deploy dalam 1 jam terakhir di tab **Actions** GitHub.

## 3. Mitigasi (jika ... maka ...)
- Jika `db` mati / koneksi Neon terputus -> nyalakan kembali `db` (lab: `docker compose start db`, atau cek endpoint Neon & variabel `DATABASE_URL` di Railway), lalu tunggu `/health` kembali `200`.
- Jika baru saja deploy `< 1 jam` lalu -> lakukan rollback ke tag image stabil sebelumnya (langkah 5).

## 4. Eskalasi
- Jika `15 menit` belum pulih -> panggil Incident Commander (**Moh Andika Fajar M**) lewat grup WA Kelompok 3.
- Jika data pribadi pasien/kunjungan terdampak -> **Moh Andika Fajar M** memutuskan langkah isolasi, **Pankrasius Jaya** menulis pemberitahuan resmi.

## 5. Rollback
- Production (Railway): buka **Settings > Source** pada service `tb-kel3`, ubah tag image kembali ke hash commit stabil sebelumnya (misal `ghcr.io/dikapntk/tb-kel3:dddbc47`), lalu klik **Deploy / Redeploy**.
- Insiden dinyatakan pulih bila `/health` mengembalikan `200` dan status alert di Grafana kembali **Normal**.
