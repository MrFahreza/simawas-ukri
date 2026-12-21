# SIMAWAS UKRI — Sistem Pengawasan Mahasiswa UKRI

Aplikasi web monolitik (Laravel 12) untuk mengawasi kinerja mahasiswa Universitas Kebangsaan Republik Indonesia.
Mulai dari kelompok mahasiswa penerima KIP-K, kinerja dinilai dengan metode **Simple Additive Weighting (SAW)**
dengan pendekatan multi indikator, lalu sistem mengirim email peringatan atau apresiasi.

Proyek ini adalah re-engineering dari sistem skripsi sebelumnya (backend Flask + MongoDB + frontend statis)
tanpa mengubah alur bisnisnya. Naskah acuan: Fahreza dkk., *Jurnal Algoritma* Vol. 22 No. 2, 2025,
DOI 10.33364/algoritma/v.22-2.2561.

## Daftar isi

1. [Prasyarat](#1-prasyarat)
2. [Instalasi lokal](#2-instalasi-lokal)
3. [Menjalankan aplikasi](#3-menjalankan-aplikasi)
4. [Menjalankan test](#4-menjalankan-test)
5. [Aturan bisnis dan lokasi konfigurasinya](#5-aturan-bisnis-dan-lokasi-konfigurasinya)
6. [Alur kerja branch](#6-alur-kerja-branch)
7. [Deploy ke VPS (staging dan production)](#7-deploy-ke-vps-staging-dan-production)
8. [Membuat ulang fixture acuan SAW](#8-membuat-ulang-fixture-acuan-saw)
9. [Perbedaan yang disengaja dari sistem lama](#9-perbedaan-yang-disengaja-dari-sistem-lama)
10. [Struktur proyek](#10-struktur-proyek)

## 1. Prasyarat

| Kebutuhan | Versi | Cek dengan |
|---|---|---|
| PHP | 8.2 atau lebih baru, dengan ekstensi `pdo_mysql`, `mbstring`, `xml`, `zip`, `gd`, `ctype`, `fileinfo` | `php -v` dan `php -m` |
| Composer | 2.x | `composer --version` |
| MySQL | 8.0 atau lebih baru | `mysql --version` |
| Akun SMTP | Misalnya Gmail dengan *App Password* | — |

Node.js tidak diperlukan: seluruh aset front-end sudah ada di `public/assets` dan tidak melalui proses build.

## 2. Instalasi lokal

1. Pasang dependensi PHP.

   ```bash
   composer install
   ```

2. Salin berkas environment lalu buat kunci aplikasi.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Keluaran yang diharapkan: `INFO  Application key set successfully.`

3. Buat database MySQL.

   ```bash
   mysql -u root -p -e "CREATE DATABASE simawas_ukri CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

4. Isi `.env`. Bagian yang wajib disesuaikan:

   ```dotenv
   DB_DATABASE=simawas_ukri
   DB_USERNAME=root
   DB_PASSWORD=<password MySQL Anda, kosongkan jika tidak ada>

   ADMIN_USERNAME=admin
   ADMIN_EMAIL=<email admin; menerima notifikasi dan password reset>
   ADMIN_PASSWORD=<password awal admin, minimal 8 karakter>

   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=<alamat email pengirim>
   MAIL_PASSWORD=<App Password>
   ```

   Selama pengembangan, `MAIL_MAILER=log` menulis email ke `storage/logs/laravel.log` tanpa mengirim apa pun.

5. Jalankan migrasi dan seeder.

   ```bash
   php artisan migrate --seed
   ```

   Keluaran yang diharapkan: delapan migrasi berstatus `DONE` (tabel `users`, `cache`, `jobs`, `kelompok`, `mahasiswa`,
   `penilaian`, `hasil_penilaian`, `jadwal`), lalu `KelompokSeeder` dan `AdminSeeder` berstatus `DONE`.
   Seeder menolak berjalan bila `ADMIN_EMAIL` atau `ADMIN_PASSWORD` kosong. Seeder aman dijalankan ulang.

## 3. Menjalankan aplikasi

Buka tiga terminal di folder proyek.

| Terminal | Perintah | Fungsi |
|---|---|---|
| 1 | `php artisan serve` | Web di `http://127.0.0.1:8000` |
| 2 | `php artisan queue:work` | Memproses antrean email hasil penilaian |
| 3 | `php artisan schedule:work` | Menjalankan jadwal perhitungan SAW yang jatuh tempo (setiap menit) |

Uji cepat:

1. Buka `http://127.0.0.1:8000`. Anda diarahkan ke `/login`.
2. Masuk dengan `ADMIN_USERNAME` dan `ADMIN_PASSWORD` dari `.env`. Anda masuk ke dashboard.
3. Di **Data Mahasiswa**, tambahkan satu mahasiswa. Di **Penilaian Mahasiswa**, isi penilaiannya.
4. Di dashboard, klik **Lakukan Penilaian (SAW)**. Hasil dan ranking muncul di tabel.

Email hanya terkirim bila `queue:work` berjalan. Tanpa itu, email menumpuk di tabel `jobs`.

## 4. Menjalankan test

```bash
php artisan test
```

Test memakai SQLite di memori (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL Anda.
Keluaran yang diharapkan: `Tests: 48 passed`.

Test terpenting adalah `tests/Feature/SawGoldenTest.php`. Ia membandingkan hasil perhitungan (skor, ranking ganda, status)
dan email yang terkirim dengan `tests/Fixtures/saw_golden.json`, yaitu keluaran **kode Flask lama** yang dijalankan pada
43 mahasiswa uji (termasuk kasus batas rating, skor kembar, dan skor tepat 0,70). Selama test ini hijau, alur bisnis
SAW identik dengan sistem lama.

## 5. Aturan bisnis dan lokasi konfigurasinya

Semua angka kebijakan berada di satu berkas: **`config/saw.php`**. Mengubah bobot, rating, atau ambang tidak memerlukan
perubahan kode lain.

| Aturan | Nilai | Kunci di `config/saw.php` |
|---|---|---|
| Bobot keaktifan organisasi | jabatan 0,2; program kerja 0,45; kinerja 0,15; lomba 0,2 | `bobot_keaktifan_organisasi` |
| Bobot kriteria SAW | organisasi (c1) 0,25; IPK (c2) 0,35; kehadiran (c3) 0,40 | `kriteria.*.bobot` |
| Tabel rating 1–5 | organisasi: 5, ≥3, ≥2, ≥1; IPK: 4, ≥2,75, ≥2, ≥1; kehadiran: ≥100%, ≥85%, ≥75%, ≥60% | `kriteria.*.rating` |
| Ambang peringatan | skor standar < 0,7 | `ambang_peringatan` |
| Skala standar | 5 | `skala_maksimum` |
| Kriteria dianggap lemah | per jalur: manual, terjadwal, peringatan tunggal | `rating_lemah_maksimum` |

Cara kerja perhitungan (`app/Saw/SawCalculator.php`, `app/Saw/SawService.php`):

1. Nilai mentah diubah menjadi rating 1–5 per kriteria.
2. Dua normalisasi dihitung: **relatif** (rating dibagi rating tertinggi di data) menghasilkan `ranking_saw`,
   dan **standar** (rating dibagi 5) menghasilkan `ranking_standar` dan menentukan status.
3. Status "Perlu Peringatan" berlaku bila skor standar < 0,7 **dan** mahasiswa punya email.
   Mahasiswa tanpa email selalu berstatus "Standar Terpenuhi" (perilaku sistem lama).
4. Email peringatan hanya dikirim bila ada kriteria yang lemah; email apresiasi dikirim untuk yang memenuhi standar.
5. Hasil lama dihapus lalu diganti hasil baru pada setiap perhitungan.

Tiga jalur perhitungan:

| Jalur | Pemicu | Periode di email | Ambang IPK lemah | Email ke admin |
|---|---|---|---|---|
| Manual | Tombol di dashboard | "ini" | rating ≤ 3 | Tidak |
| Terjadwal | Menu **Tambah Jadwal** (misalnya akhir semester) | Nama periode jadwal | rating ≤ 4 | Ya |
| Peringatan tunggal | Tombol per mahasiswa di dashboard | (kosong) | rating ≤ 3 untuk IPK, ≤ 2 untuk organisasi | Tidak |

## 6. Alur kerja branch

| Branch | Fungsi | Lingkungan |
|---|---|---|
| `work` | Pengembangan sehari-hari | Lokal |
| `staging` | Uji sebelum rilis | VPS dev |
| `main` | Rilis | VPS production |

Alurnya satu arah: `work` → `staging` → `main`. Jangan commit langsung ke `staging` atau `main`.

```bash
git checkout staging && git merge --no-ff work && git push origin staging
git checkout main && git merge --no-ff staging && git push origin main
git checkout work
```

Hubungkan remote sekali saja setelah repo GitHub dibuat:

```bash
git remote add origin git@github.com:<akun>/simawas-ukri.git
git push -u origin main staging work
```

## 7. Deploy ke VPS (staging dan production)

Contoh untuk Ubuntu dengan nginx, PHP-FPM 8.2, MySQL, dan Supervisor. Ulangi di setiap VPS (staging dan production)
dengan `.env` masing-masing. Berkas contoh ada di folder `deploy/`.

**Penyiapan awal (sekali per server):**

1. Pasang paket.

   ```bash
   sudo apt install nginx mysql-server supervisor git unzip php8.2-fpm php8.2-cli php8.2-mysql php8.2-mbstring php8.2-xml php8.2-zip php8.2-gd php8.2-curl composer
   ```

2. Ambil kode dan siapkan `.env`.

   ```bash
   sudo git clone <url-repo> /var/www/simawas-ukri
   cd /var/www/simawas-ukri
   sudo cp .env.example .env
   sudo nano .env
   ```

   Nilai khusus server: `APP_ENV=production` (`staging` untuk VPS dev), `APP_DEBUG=false`, `APP_URL=https://<domain>`,
   kredensial database, `ADMIN_*`, dan `MAIL_*`.

3. Pasang dependensi, kunci aplikasi, migrasi, dan izin folder.

   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate
   php artisan migrate --force --seed
   sudo chown -R www-data:www-data storage bootstrap/cache
   ```

4. Pasang konfigurasi web dan worker antrean.

   ```bash
   sudo cp deploy/nginx.conf.example /etc/nginx/sites-available/simawas
   sudo ln -s /etc/nginx/sites-available/simawas /etc/nginx/sites-enabled/simawas
   sudo cp deploy/supervisor-queue.conf /etc/supervisor/conf.d/simawas-queue.conf
   sudo nginx -t && sudo systemctl reload nginx
   sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status
   ```

   Keluaran yang diharapkan: `simawas-queue:simawas-queue_00   RUNNING`.

5. Pasang cron untuk scheduler (menjalankan `simawas:jalankan-jadwal` setiap menit).

   ```bash
   sudo crontab -u www-data -e
   ```

   Tambahkan baris:

   ```cron
   * * * * * cd /var/www/simawas-ukri && php artisan schedule:run >> /dev/null 2>&1
   ```

**Rilis berikutnya:**

```bash
cd /var/www/simawas-ukri
sudo -u www-data ./deploy/deploy.sh staging   # untuk VPS dev
sudo -u www-data ./deploy/deploy.sh main      # untuk VPS production
```

Skrip ini mengaktifkan mode pemeliharaan, menarik kode, memasang dependensi, menjalankan migrasi, membangun cache,
me-restart worker antrean, lalu membuka kembali situs.

**Pemeriksaan setelah deploy:**

1. `curl -I https://<domain>/up` mengembalikan `HTTP/2 200`.
2. Masuk ke `/login`, lalu jalankan satu perhitungan manual dan pastikan email sampai.
3. Buat jadwal dua menit ke depan di menu **Tambah Jadwal**; statusnya berubah menjadi centang dan admin menerima email.

## 8. Membuat ulang fixture acuan SAW

Fixture dihasilkan dengan menjalankan kode Flask lama. Hanya perlu dilakukan bila data uji berubah.
Kode lama tidak menyertakan `requirements.txt`, jadi buat lingkungan Python sendiri (Python 3.10 atau lebih baru):

```bash
python3 -m venv /tmp/pyenv
/tmp/pyenv/bin/pip install flask pymongo pandas numpy openpyxl flask-apscheduler flask-cors python-dotenv pytz pyjwt
/tmp/pyenv/bin/python -I tests/Fixtures/legacy/generate_saw_golden.py <folder backend-skripsi> tests/Fixtures/saw_golden.json
```

Keluaran yang diharapkan: `rows: 43 with email: 37`. Setelah itu jalankan `php artisan test`.

## 9. Perbedaan yang disengaja dari sistem lama

Alur bisnis tidak berubah. Perbedaan berikut bersifat teknis atau perbaikan, dan semuanya tercakup test.

| Hal | Sistem lama | Sistem baru |
|---|---|---|
| Database | MongoDB | MySQL (relasional, foreign key) |
| Autentikasi | JWT di `localStorage`, 4 jam | Sesi server dan CSRF, 240 menit tidak aktif |
| Admin awal | `admin` / `admin` di kode | Dari `ADMIN_*` di `.env`, seeder menolak password kosong |
| Penjadwalan | APScheduler dengan job store Mongo | Command `simawas:jalankan-jadwal` tiap menit dengan klaim atomik (tanpa email ganda) |
| Jadwal terlewat saat server mati | Dilewati | Dijalankan saat server hidup kembali |
| Pengiriman email hasil | Sinkron | Antrean (`queue:work`); kegagalan email tidak menggagalkan perhitungan |
| Hasil saat mahasiswa dihapus | Baris hasil yatim tertinggal | Ikut terhapus (cascade) |
| `nama` dan `semester` di penilaian dan hasil | Disalin dan bisa basi | Selalu dibaca dari data mahasiswa |
| Nama pengirim di email | "Sistem Pengawasan Mahasiswa KIP-K" | "Sistem Pengawasan Mahasiswa UKRI" |
| Validasi input penilaian | Hanya di front-end | Juga di server (0–5, IPK 0–4, kehadiran 0–100) |
| Ubah email admin | Tanpa validasi format | Format email divalidasi |
| Percobaan login dan reset password | Tanpa pembatasan | Dibatasi 10 dan 5 per menit |
| Form edit penilaian | Kolom kehadiran terisi 0,85 sehingga tersimpan 0,0085 saat disimpan ulang | Terisi 85 |
| Teks escape di tabel | Tidak di-escape | Di-escape (mencegah XSS) |
| Judul ekspor Excel | "PENILIAN" (salah ketik) | Dipertahankan apa adanya agar identik |

## 10. Struktur proyek

```
app/
  Console/Commands/JalankanJadwalSaw.php   command scheduler jadwal
  Http/Controllers/                        Auth, Mahasiswa, Penilaian, HasilSaw, Jadwal
  Mail/                                    email peringatan, apresiasi, notifikasi admin, password baru
  Models/                                  Kelompok, Mahasiswa, Penilaian, HasilPenilaian, Jadwal, User
  Saw/                                     SawCalculator, SawService, KeaktifanOrganisasi
  Support/                                 PyRound, TabelUnggahan (baca xlsx/csv)
config/saw.php                             seluruh kebijakan penilaian
config/simawas.php                         kredensial admin awal
database/                                  migration, seeder, factory
deploy/                                    contoh nginx, Supervisor, skrip deploy
public/assets/                             CSS dan JS halaman
resources/views/                           layout, halaman, template email
routes/web.php                             halaman dan endpoint JSON (sesi)
tests/Fixtures/                            acuan SAW dari sistem lama
```
