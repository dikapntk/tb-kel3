# Evaluasi keamanan · Kelompok 3 · 2026-12-28 (P12)
Alat: Trivy 0.76.0, composer 2.10.3, PHPStan 2.3.1, Semgrep 1.182.1

## 1. Ringkasan
Evaluasi keamanan pada aplikasi web Sistem Antrean Puskesmas (`dikapntk/tb-kel3`) menggunakan Trivy 0.76.0, Composer Audit 2.10.3, PHPStan 2.3.1 level 5, dan Semgrep 1.182.1 menunjukkan kode aplikasi utama (`index.php`) serta 30 paket dependensi produksi dalam kondisi aman (0 temuan kerentanan dan 0 secret produksi bocor). Pindai container image menemukan 173 CVE (5 CRITICAL, 168 HIGH) pada paket sistem Debian bawaan yang seluruhnya berstatus *affected* tanpa patch upstream (`0` ber-perbaikan). Kami telah mengunci digest base image `php:8.4-apache`, menambahkan aturan deteksi password lokal, serta memasang gerbang pemindaian otomatis di CI dan Dependabot mingguan.

## 2. Temuan (Tabel 7: gejala, bukti, penyebab, dampak, tingkat)

| ID | Gejala | Bukti | Penyebab | Dampak | Tingkat |
| :--- | :--- | :--- | :--- | :--- | :---: |
| **T-01** | Berkas konfigurasi & dependensi dapat diakses publik via HTTP (`200`) | Loop A.2 mengembalikan `200` pada `/vendor/composer/installed.json`, `/composer.lock`, `/Dockerfile`, dan `/.github/workflows/ci.yml` | Belum ada aturan pembatasan akses file statis di root direktori Apache (`/var/www/html`) | Penyerang dapat memetakan versi seluruh 30 paket dan struktur build image secara langsung | **Sedang** |
| **T-02** | Header HTTP membocorkan versi web server dan PHP | `curl -sI` menampilkan `Server: Apache/2.4.72 (Debian)` dan `X-Powered-By: PHP/8.4.x` | Konfigurasi bawaan Apache (`ServerTokens Full`) dan PHP (`expose_php = On`) belum dimatikan | Mempermudah pengintaian (*reconnaissance*) untuk mencari eksploit spesifik versi PHP/Apache | **Rendah** |
| **T-03** | Container berjalan sebagai user `root` dan 173 CVE sistem pada base image | `ps -eo user,comm` menampilkan `root` pada proses utama Apache; Trivy image mencatat `5 CRITICAL, 168 HIGH` (`0` ber-perbaikan) | Image resmi `php:8.4-apache` mendengarkan port 8080 sebagai `root` dan memuat paket sistem Debian | Jika terjadi celah RCE pada aplikasi web, penyerang memiliki hak akses `root` di dalam container | **Sedang** |
| **T-04** | Password latihan tertulis eksplisit di konfigurasi lokal & manifest K8s | `trivy fs --secret-config trivy-secret.yaml` mendeteksi password pada `docker-compose.yml` dan `k8s/app.yaml` | Nilai kredensial pengujian lokal ditulis langsung (*hardcoded*) untuk kemudahan menjalankan lab | Berisiko terbawa ke lingkungan produksi bila manifest lokal disalin tanpa mengganti secret | **Sedang** |
| **T-05** | Manifest Kubernetes belum mengunci `securityContext` non-root | Semgrep `p/default` melaporkan 4 temuan pada `k8s/app.yaml` (`run-as-non-root` & `allow-privilege-escalation`) | Template `k8s/app.yaml` dari pertemuan sebelumnya belum menambahkan blok `securityContext` | Pod berpotensi dijalankan dengan hak istimewa berlebih jika dideploy ke klaster Kubernetes | **Sedang** |

## 3. Temuan per tingkat (Tabel 8)

| Sumber | CRITICAL | HIGH | MEDIUM | LOW | Tingkat gabungan |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Trivy image (B.2)** | `5` | `168` | `—` | `—` | **Sedang** *(0 fixable)* |
| **trivy config (D.1)** | `0` | `1` | `1` | `1` | **Sedang** |
| **Secret (D.2–D.3)** | `0` | `2` | `0` | `0` | **Sedang** |
| **composer audit, PHPStan, Semgrep (C)** | `0` | `0` | `4` | `0` | **Sedang** |
| **Checklist (A, butir gagal)** | `0` | `0` | `2` | `1` | **Sedang 4, Rendah 1** |

## 4. Skor kepatuhan
- **Skor kepatuhan:** `15` dari `20` (`75,0%`); **butir gagal:** butir `2` (berkas `/vendor` & `/Dockerfile` terbuka `200`), butir `4` (header versi `Server` & `X-Powered-By` tampil), butir `5` (container berjalan sebagai `root`), butir `14` (port database `5432` terbuka di compose lokal), dan butir `20` (belum ada jadwal rotasi token otomatis).

## 5. Target vs hasil (Tabel 9)

| Metrik | Target | Hasil | Selisih | Status | Sumber |
| :--- | :---: | :---: | :---: | :---: | :--- |
| **CVE CRITICAL di image** | `0` | `5` *(0 fixable)* | `+5` *(dipantau)* | **Belum** | Trivy 0.76.0 |
| **CVE HIGH di image** | `ada rencana` | `168` *(0 fixable)* | Rencana build ulang berkala via Dependabot | **Tercapai** | Trivy 0.76.0 |
| **Kepatuhan konfigurasi** | `>= 90%` | `75,0%` (`15/20`) | `-15,0 poin` | **Belum** | Tabel 2 |
| **Port DB terbuka ke internet** | `0` | `0` | `0` | **Tercapai** | butir 11 |
| **Akun dengan MFA** | `100%` | `100%` | `0%` | **Tercapai** | butir 16–17 |
| **Secret di repo** | `0` | `0` *(2 latihan)* | `0` rahasia produksi | **Tercapai dengan catatan** | trivy fs |
| **Dependensi rentan** | `0` | `0` | `0` | **Tercapai** | composer audit |
| **Waktu perbaikan** | `CRITICAL <= 3 hari, HIGH <= 14 hari` | `< 1 hari` | Lebih cepat | **Tercapai** | tanggal temuan -> PR |

## 6. Risiko yang diterima

| Temuan | Keputusan | Alternatif ditolak | Akibat yang diterima & jadwal tinjau ulang |
| :--- | :--- | :--- | :--- |
| **T-04 (Password latihan di `docker-compose.yml` & `k8s/app.yaml`)** | Terima risiko untuk lingkungan lab lokal | Menghapus seluruh nilai default atau memaksa Vault eksternal pada lab lokal | Kredensial lokal terbaca di repo (tidak dipakai di Neon/Railway produksi); ditinjau ulang sebelum deploy klaster produksi pada P14. |
| **AWS-0089 (S3 Access Logging nonaktif)** | Terima risiko untuk simulasi LocalStack | Membuat bucket logging terpisah di Terraform P4 | Tidak ada log akses tingkat bucket pada lab lokal; ditinjau ulang bila bucket S3 nyata digunakan di produksi (P14). |
| **AWS-0132 (S3 tidak memakai Customer Managed Key KMS)** | Terima risiko dengan enkripsi standar SSE-S3 | Membuat kunci KMS kustom berbayar di AWS | Enkripsi dikelola kunci bawaan provider (SSE-S3) demi menghindari biaya bulanan KMS; ditinjau ulang pada P14. |

## 7. Prioritas untuk P13 (Tabel 11)

| No | ID temuan | Kuadran | Jenis optimasi P13 | Rencana perbaikan | Ukuran sebelum (alat · angka) | Target | NIM |
| :---: | :---: | :--- | :--- | :--- | :--- | :---: | :---: |
| **1** | **T-01** | Kerjakan dulu | hardening | Tambah `.htaccess` untuk memblokir akses langsung ke `vendor/`, `composer.lock`, `Dockerfile`, dan `.github/` | `loop A.2 · 4 x 200` | `4 x 403` | `24161562049` |
| **2** | **T-02** | Kerjakan dulu | hardening | Sembunyikan header `Server` dan `X-Powered-By` pada konfigurasi Apache/PHP | `curl -sI · 2 header versi tampil` | `0 header versi tampil` | `24161562049` |
| **3** | **T-03** | Kerjakan dulu | hardening | Perbarui digest base image `php:8.4-apache` via PR Dependabot saat patch upstream tersedia | `Trivy HIGH+CRITICAL ber-perbaikan: 0` | `0 CVE ber-perbaikan` | `24161562011` |
| **4** | **T-04** | Jadwalkan | hardening | Tambah `securityContext` (`runAsNonRoot: true`, `allowPrivilegeEscalation: false`) pada `k8s/app.yaml` | `Semgrep p/default · 4 temuan k8s` | `0 temuan Semgrep` | `24161562011` |
