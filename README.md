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
6. [Alur kerja branch (SOP Git)](#6-alur-kerja-branch-sop-git)
7. [Deploy ke VPS (staging dan production)](#7-deploy-ke-vps-staging-dan-production)
8. [Membuat ulang fixture acuan SAW](#8-membuat-ulang-fixture-acuan-saw)
9. [Perbedaan yang disengaja dari sistem lama](#9-perbedaan-yang-disengaja-dari-sistem-lama)
10. [Struktur proyek dan arsitektur](#10-struktur-proyek-dan-arsitektur)
11. [Konvensi penulisan kode](#11-konvensi-penulisan-kode)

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

## 6. Alur kerja branch (SOP Git)

Tujuan: riwayat commit lurus (tanpa merge commit), setiap perubahan mudah ditelusuri, dan kode yang sampai
ke `main` sudah pernah diuji di VPS staging. Alur ini mengikuti SOP Git terbaru yang Anda pakai di proyek
lain (rebase sebelum rilis, fast-forward saja, satu perubahan satu commit), disesuaikan untuk proyek solo di GitHub.

### 6.1 Jenis branch

| Branch | Fungsi | Lingkungan | Boleh di-push langsung? |
|---|---|---|---|
| `main` | Kode yang sedang berjalan di production | VPS production | Tidak. Hanya fast-forward dari commit yang sudah lolos di staging. |
| `staging` | `main` + perubahan yang sedang diuji | VPS dev | Tidak. Hanya fast-forward dari branch kerja. |
| `<nama>/<jenis>/<yyyymmdd>-<deskripsi>` | Satu pekerjaan, berumur pendek, dihapus setelah rilis | Lokal | Ya, hanya Anda yang memakainya. |

Aturan nama branch kerja:
- `<nama>`: nama Anda, huruf kecil, contoh `reza`.
- `<jenis>`: salah satu dari `feat`, `fix`, `hotfix`, `refactor`, `chore`, `docs`, `test`.
- `<yyyymmdd>`: tanggal branch dibuat (WIB).
- `<deskripsi>`: huruf kecil, dipisah tanda hubung, singkat dan spesifik.
- Contoh: `reza/feat/20261222-kolom-prodi-mahasiswa`, `reza/hotfix/20261223-email-tidak-terkirim`.

### 6.2 Format pesan commit

```
<jenis>(<modul>): <ringkasan singkat dalam bahasa Indonesia>

Penyebab / latar belakang perubahan.
Apa yang diubah.
```

- `<jenis>` huruf kecil, sama dengan jenis branch. `<modul>` contoh: `saw`, `jadwal`, `mahasiswa`, `penilaian`, `auth`, `email`, `ui`, `deploy`.
- Contoh subjek: `fix(jadwal): jalankan jadwal yang terlewat saat server mati`.
- Baris subjek yang sama dipakai sebagai judul Pull Request.

### 6.3 Langkah kerja untuk satu perubahan

Contoh memakai branch `reza/feat/20261222-kolom-prodi-mahasiswa`. Ganti dengan nama branch Anda.

1. **Mulai dari `main` terbaru di remote.** Jangan bercabang dari `staging`, dari `main` lokal yang belum di-fetch, atau dari branch lama.
   ```bash
   git fetch origin
   git switch -c reza/feat/20261222-kolom-prodi-mahasiswa origin/main
   ```
   Hasil yang diharapkan: `Switched to a new branch 'reza/feat/20261222-kolom-prodi-mahasiswa'`.

2. **Kerjakan dan uji di lokal.** Boleh commit berkali-kali selama bekerja.
   ```bash
   php artisan test
   vendor/bin/pint --test
   ```
   Hasil yang diharapkan: `Tests: 48 passed` (atau lebih), dan Pint menulis `PASS`.

3. **Rebase di atas `main` terbaru.** Wajib dilakukan sebelum langkah 4.
   ```bash
   git fetch origin
   git rebase origin/main
   ```
   Jika ada konflik: selesaikan file satu per satu (lihat 6.5), lalu `git add <file>` dan `git rebase --continue`. Untuk membatalkan: `git rebase --abort`.

4. **Jadikan satu commit.** Karena langkah 3 sudah dilakukan, `reset --soft` aman dan tidak membuang commit orang lain.
   ```bash
   git reset --soft origin/main
   git commit
   ```
   Tulis pesan sesuai 6.2.

5. **Periksa tiga hal sebelum push.**
   ```bash
   git rev-list --count HEAD..origin/main        # harus 0
   git log --oneline origin/main..HEAD           # harus tepat 1 baris
   git diff --stat origin/main HEAD              # hanya file yang Anda ubah
   ```
   Kalau salah satu tidak sesuai, jangan push. Perbaiki dulu (biasanya ulangi langkah 3).

6. **Push branch kerja.** `--force-with-lease` aman karena hanya Anda yang memakai branch ini.
   ```bash
   git push --force-with-lease -u origin reza/feat/20261222-kolom-prodi-mahasiswa
   ```

7. **Naikkan ke `staging` dengan fast-forward.** Jika git menolak ("not possible to fast-forward"), berarti `staging` berisi commit lain. Periksa dulu isi `staging` dengan `git log --oneline origin/main..origin/staging`, lalu rebase branch Anda ke `origin/staging` (`git rebase origin/staging`) dan ulangi dari langkah 5. Jangan dipaksa dengan `--force`.
   ```bash
   git fetch origin
   git push origin reza/feat/20261222-kolom-prodi-mahasiswa:staging
   ```
   Dengan cara ini SHA commit di `staging` sama persis dengan di branch kerja dan nanti di `main`.
   Lalu deploy ke VPS dev: SSH ke server, jalankan `./deploy/deploy.sh` (lihat bagian 7).

8. **Uji di VPS staging.** Jalankan skenario perubahan Anda di browser staging, lalu skenario smoke test: login, tambah mahasiswa dan penilaian, klik **Lakukan Penilaian (SAW)**, pastikan email masuk ke antrean dan terkirim. Simpan bukti (tangkapan layar atau log) di deskripsi PR.

9. **Rilis ke `main` dengan fast-forward** dari commit yang tadi lolos uji.
   ```bash
   git fetch origin
   git log --oneline --reverse origin/main..origin/staging   # baris pertama harus commit Anda
   git push origin origin/staging:main
   ```
   Jika `staging` berisi commit lain yang belum lolos uji, kirim hanya SHA milik Anda: `git push origin <sha>:main`. Git akan menolak jika itu bukan fast-forward, dan itu memang yang diinginkan.
   Lalu deploy ke VPS production dengan `./deploy/deploy.sh`.

10. **Bersihkan dan verifikasi kesehatan branch.**
    ```bash
    git push origin --delete reza/feat/20261222-kolom-prodi-mahasiswa
    git branch -D reza/feat/20261222-kolom-prodi-mahasiswa
    git rev-list --left-right --count origin/main...origin/staging
    git rev-list --merges --count origin/main..origin/staging
    ```
    Hasil yang diharapkan: angka kiri pada baris pertama `0` (`main` tidak pernah di depan `staging`), dan baris kedua `0` (tidak ada merge commit).
    Jika angka kiri lebih dari 0, jangan rilis lagi sampai diperbaiki.

Pull Request di GitHub (opsional tetapi disarankan untuk jejak review): buat PR dari branch kerja ke `staging`, tetapi **jangan klik tombol Merge**. Naikkan lewat `git push` pada langkah 7 supaya SHA tidak berubah (tombol Merge/Squash/Rebase di GitHub membuat commit baru). GitHub akan menandai PR sebagai merged sendiri.

### 6.4 Hotfix

Untuk bug di production yang harus segera diperbaiki:
1. Buat branch `reza/hotfix/<yyyymmdd>-<deskripsi>` dari `origin/main` (langkah 1).
2. Kerjakan perbaikan sekecil mungkin, lalu langkah 2 sampai 6.
3. Tetap lewat `staging` dulu (langkah 7 dan 8), dengan uji yang dipersingkat ke skenario yang rusak.
4. Rilis ke `main` (langkah 9), bersihkan (langkah 10). Jangan pernah memperbaiki langsung di `main`.

### 6.5 Konflik dan pembatalan

- Konflik saat rebase: buka file yang konflik, pilih kode yang benar sesuai perubahan Anda, **jangan mengambil satu file utuh dari satu sisi** (`--ours` atau `--theirs`) kecuali hanya Anda yang pernah mengubah file itu. Setelah selesai, periksa ulang baris `use` (import) di file PHP, lalu jalankan `php artisan test`.
- Batalkan rebase: `git rebase --abort`.
- Salah push ke `staging`: perbaikan dengan commit baru lewat langkah 1 sampai 7. Jangan `git push --force` ke `staging` atau `main`.
- Perubahan dibatalkan sebelum rilis dan sudah ada di `staging`: buat commit `revert` lewat branch kerja baru.

### 6.6 Bug ditemukan saat uji di staging

Buat branch `reza/fix/<yyyymmdd>-revisi-<deskripsi>` dari `origin/staging`, satu commit, naikkan ke `staging` (langkah 4 sampai 8). Saat rilis, kedua commit (perubahan awal dan revisi) ikut naik ke `main` secara berurutan. Riwayat tetap lurus.

### 6.7 Yang dilarang

- Merge commit di `main` atau `staging` (`git merge` tanpa `--ff-only`, tombol Merge di GitHub).
- Push langsung ke `main` dari branch kerja tanpa melewati `staging`.
- `git push --force` ke `main` atau `staging` (`--force-with-lease` hanya untuk branch kerja Anda sendiri).
- `git merge main` ke dalam branch kerja. Pakai `git rebase origin/main`.
- `git reset --soft` tanpa rebase terlebih dahulu (commit tunggal bisa diam-diam membatalkan commit lain di `main`).
- Commit `.env`, `vendor/`, `storage/*.key`, atau file berisi password SMTP.
- Melewati langkah pemeriksaan di 6.3 nomor 5 dan 10.

### 6.8 Setup satu kali

Setelah repo GitHub dibuat dan dikosongkan:

```bash
git remote add origin git@github.com:<akun>/simawas-ukri.git
git push -u origin main staging
```

Riwayat awal proyek ini ada di branch lokal `work` (8 commit hasil re-engineering). Ini satu-satunya pengecualian aturan "satu perubahan satu commit":
```bash
git push origin work:staging      # uji di VPS staging dulu
git push origin work:main         # setelah lolos uji
git branch -m work reza/chore/20261221-reengineering-laravel
```
Sesudah itu semua pekerjaan baru memakai alur 6.3. Di GitHub aktifkan **Settings → Branches → Add rule** untuk `main` dan `staging`: *Require linear history* dan *Restrict deletions*, dan matikan *Allow force pushes*.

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

## 10. Struktur proyek dan arsitektur

### 10.1 Gaya arsitektur

SIMAWAS UKRI adalah **monolit Laravel 12 berlapis**. Satu aplikasi melayani halaman HTML (Blade), endpoint JSON, email, dan scheduler. Tidak ada layanan backend terpisah. Alasannya: sistem lama terpecah menjadi Flask dan frontend statis di Netlify sehingga sulit dijalankan dan dipahami ulang. Satu aplikasi, satu repo, satu deploy.

```
Browser (Blade + JS fetch)
   │  HTTP, sesi + CSRF
   ▼
routes/web.php ── middleware (auth, throttle) ──► Controller   (app/Http/Controllers)
                                                      │  validasi input, bentuk respons {code, message, data}
                                                      ▼
                                                  Service      (app/Saw/SawService)
                                                      │  alur perhitungan, transaksi, kirim email
                                          ┌───────────┴───────────┐
                                          ▼                       ▼
                                  Calculator (murni)        Model Eloquent ──► MySQL
                                  (app/Saw/SawCalculator)   (app/Models)
                                          ▲
                                  config/saw.php  (bobot, rating, ambang)

Scheduler (php artisan schedule:run tiap menit) ──► simawas:jalankan-jadwal ──► SawService
Queue worker (php artisan queue:work) ◄── Mailable berstatus ShouldQueue (tabel jobs)
```

Tanggung jawab tiap lapisan:

| Lapisan | Lokasi | Tugas | Tidak boleh |
|---|---|---|---|
| Route | `routes/web.php` | Memetakan URL ke controller atau view, memasang middleware | Berisi logika bisnis |
| Controller | `app/Http/Controllers` | Validasi input, memanggil service atau model, membentuk respons JSON atau view | Menghitung SAW, mengirim email langsung |
| Service | `app/Saw/SawService.php` | Mengatur satu alur bisnis penuh: ambil data, hitung, simpan di transaksi, kirim email setelah commit | Mengetahui detail HTTP |
| Calculator | `app/Saw/SawCalculator.php` | Perhitungan SAW murni dari array ke array, tanpa database dan tanpa email | Mengakses database, `config()` selain lewat konstruktor |
| Model | `app/Models` | Tabel, relasi, cast | Logika alur bisnis |
| Konfigurasi kebijakan | `config/saw.php` | Semua angka penilaian (bobot, rating, ambang, batas kriteria lemah per jalur) | Dipakai selain lewat `SawCalculator::dariKonfigurasi()` |
| Mail | `app/Mail` + `resources/views/emails` | Isi dan subjek email | Menentukan siapa yang dikirimi email |
| Support | `app/Support` | Fungsi bantu tanpa status (pembulatan gaya Python, pembaca xlsx/csv) | Bergantung pada model |
| Command | `app/Console/Commands` | Pintu masuk CLI, hanya memanggil service | Berisi logika bisnis |

### 10.2 Keputusan arsitektur dan alasannya

| Keputusan | Alasan |
|---|---|
| Calculator murni dipisah dari Service | Bisa diuji tanpa database dan dibandingkan langsung dengan hasil kode Flask lama (`tests/Fixtures/saw_golden.json`). Tahap B (kriteria dari database) cukup mengganti sumber konfigurasi. |
| Tiga jalur perhitungan (`JalurPerhitungan`: Manual, Terjadwal, Tunggal) dengan ambang berbeda di `config/saw.php` | Sistem lama punya tiga salinan logika dengan ambang kriteria lemah yang tidak sama. Perilaku itu dipertahankan agar alur bisnis tidak berubah. |
| Sesi Laravel + CSRF, bukan JWT | Satu aplikasi, satu domain. Sesi lebih sederhana dan tidak menyimpan token di `localStorage`. |
| Respons JSON `{code, message, data}` dibuat oleh `Controller::api()` | JS dari sistem lama tetap berfungsi tanpa diubah pada bentuk respons dan pesannya. |
| Email lewat antrean database setelah transaksi commit | Hasil perhitungan tidak tertunda oleh SMTP, dan email tidak terkirim untuk hasil yang gagal tersimpan. |
| Scheduler berupa poller per menit dengan klaim atomik (`UPDATE ... WHERE selesai=false`) | Jadwal tidak terpicu dua kali walau dua proses berjalan, dan jadwal yang terlewat saat server mati dijalankan saat server hidup lagi. |
| `kelompok` sebagai tabel | Cakupan sistem seluruh mahasiswa UKRI, KIP-K hanya kelompok pertama. |
| Admin dari `.env` lewat seeder | Tidak ada password bawaan di repo. |
| MySQL | Data berelasi (mahasiswa, penilaian, hasil), butuh kunci unik dan transaksi. |

### 10.3 Struktur direktori

```
simawas-ukri/
├── app/
│   ├── Console/Commands/
│   │   └── JalankanJadwalSaw.php        simawas:jalankan-jadwal, dipanggil scheduler tiap menit
│   ├── Http/Controllers/
│   │   ├── Controller.php               basis, helper api($kode, $pesan, $tambahan)
│   │   ├── AuthController.php           login, logout, ubah password/email, lupa password
│   │   ├── MahasiswaController.php      CRUD mahasiswa
│   │   ├── PenilaianController.php      CRUD penilaian + impor xlsx/csv
│   │   ├── HasilSawController.php       daftar hasil, hitung, peringatan tunggal, ekspor Excel
│   │   └── JadwalController.php         daftar, tambah, hapus jadwal
│   ├── Mail/                            HasilPeringatanMail, HasilApresiasiMail,
│   │                                    NotifikasiAdminMail, PasswordBaruMail
│   ├── Models/                          Kelompok, Mahasiswa, Penilaian, HasilPenilaian, Jadwal, User
│   ├── Providers/AppServiceProvider.php mengikat SawCalculator dari config/saw.php
│   ├── Saw/
│   │   ├── SawCalculator.php            perhitungan murni: rating, normalisasi, skor, ranking
│   │   ├── SawService.php               alur penuh: jalankan, jalankanJadwal, kirimPeringatanTunggal
│   │   ├── JalurPerhitungan.php         enum Manual / Terjadwal / Tunggal
│   │   └── KeaktifanOrganisasi.php      bobot 4 indikator menjadi satu nilai keaktifan
│   └── Support/                         PyRound (pembulatan setara Python), TabelUnggahan
├── bootstrap/app.php                    middleware, pengalihan tamu, format error JSON (405 sesi habis)
├── config/
│   ├── saw.php                          seluruh kebijakan penilaian (ubah di sini, bukan di kode)
│   └── simawas.php                      kredensial admin awal dari .env
├── database/
│   ├── migrations/                      skema: users, kelompok, mahasiswa, penilaian, hasil_penilaian, jadwal
│   ├── seeders/                         KelompokSeeder (KIP-K), AdminSeeder
│   └── factories/                       untuk test
├── deploy/                              contoh nginx, Supervisor (queue worker), skrip deploy.sh
├── public/assets/
│   ├── css/                             satu file CSS per halaman
│   └── js/                              satu file JS per halaman + api.js (apiFetch, CSRF)
├── resources/views/
│   ├── layouts/                         app (sudah login), guest (belum login)
│   ├── partials/                        sidebar, header, footer
│   ├── auth/                            login, reset-password
│   ├── dashboard/                       index, data-mahasiswa, penilaian-mahasiswa, tambah-jadwal, ubah-email
│   └── emails/                          template email
├── routes/
│   ├── web.php                          halaman + endpoint JSON, semuanya berbasis sesi
│   └── console.php                      jadwal scheduler
└── tests/
    ├── Feature/                         API, skema DB, SawGoldenTest
    ├── Unit/                            PyRoundTest
    └── Fixtures/                        saw_golden.json + generator dari kode Flask lama
```

### 10.4 Skema database

```
kelompok 1───n mahasiswa 1───1 penilaian
                   └──────1 hasil_penilaian
users (admin)      jadwal (berdiri sendiri)
```

| Tabel | Isi penting |
|---|---|
| `kelompok` | `nama` unik (contoh: KIP-K) |
| `mahasiswa` | `kelompok_id`, `npm` unik, `nama`, `email` (opsional di skema), `semester` |
| `penilaian` | satu baris per mahasiswa: 4 indikator organisasi, `keaktifan_organisasi`, `ipk`, `persentase_kehadiran` (0 sampai 1) |
| `hasil_penilaian` | dihapus dan ditulis ulang setiap perhitungan: skor SAW, skor standar, status, dua ranking |
| `jadwal` | `nama_periode`, `jalankan_pada`, `selesai` |
| `users` | admin: `username`, `email`, `password` |
| `jobs`, `failed_jobs`, `sessions`, `cache` | bawaan Laravel untuk antrean, sesi, dan cache |

### 10.5 Alur utama: Lakukan Penilaian (SAW)

1. Tombol di `dashboard.js` memanggil `apiFetch('/hasil-saw/calculate', {method: 'POST'})`.
2. `routes/web.php` meneruskan ke `HasilSawController::hitung` setelah middleware `auth` dan cek CSRF.
3. Controller memanggil `SawService::jalankan(JalurPerhitungan::Manual)`.
4. Service membaca semua `penilaian`, meminta `SawCalculator::hitung` menghitung rating, normalisasi, skor, dan ranking.
5. Dalam satu transaksi, hasil lama dihapus dan hasil baru disimpan.
6. Setelah commit, email peringatan atau apresiasi dimasukkan ke antrean.
7. `queue:work` mengirim email lewat SMTP. Kegagalan hanya dicatat di log, perhitungan tetap sah.

Jalur terjadwal sama, tetapi dipicu `simawas:jalankan-jadwal` dan juga memberi tahu admin.

## 11. Konvensi penulisan kode

Pemeriksa otomatis: `vendor/bin/pint` (standar PSR-12 bawaan Laravel). Jalankan `vendor/bin/pint` sebelum commit dan `vendor/bin/pint --test` untuk memeriksa tanpa mengubah. Pengaturan editor ada di `.editorconfig` (UTF-8, LF, indentasi 4 spasi, baris akhir kosong).

### 11.1 Bahasa penamaan

- **Istilah domain memakai bahasa Indonesia** karena itu bahasa yang dipakai kampus: `Mahasiswa`, `Penilaian`, `kehadiran`, `jadwal`, `hasil`, `kelompok`.
- **Istilah teknis memakai bahasa Inggris**: `Controller`, `Service`, `Mail`, `queue`, `config`.
- Jangan mencampur dalam satu nama kata yang artinya sama: pilih `hitung` atau `calculate`, bukan keduanya. Di proyek ini aksi domain memakai kata kerja Indonesia (`hitung`, `kirimPeringatan`, `jalankan`).

### 11.2 Penamaan di PHP

| Elemen | Aturan | Contoh |
|---|---|---|
| Class, enum, interface | `PascalCase`, kata benda | `SawService`, `JalurPerhitungan` |
| Controller | `<Entitas>Controller`, satu entitas satu controller | `MahasiswaController` |
| Model | Tunggal, `PascalCase`; nama tabel jamak/Indonesia diatur lewat `$table` | `Mahasiswa` → tabel `mahasiswa` |
| Mailable | `<Peristiwa>Mail` | `HasilPeringatanMail` |
| Method | `camelCase`, diawali kata kerja | `kirimPeringatanTunggal()`, `hitung()` |
| Method CRUD controller | `index`, `store`, `show`, `update`, `destroy` bila memungkinkan | |
| Variabel dan properti | `camelCase` | `$daftarPenilaian`, `$skorStandar` |
| Konstanta dan case enum | `UPPER_SNAKE_CASE` untuk konstanta; `PascalCase` untuk case enum | `STATUS_PERINGATAN`, `Manual` |
| Kunci array konfigurasi | `snake_case` | `rating_lemah_maksimum` |
| Command artisan | `simawas:<aksi-dengan-tanda-hubung>` | `simawas:jalankan-jadwal` |
| Boolean | Awalan `is`, `has`, atau kata sifat yang jelas | `selesai`, `adaEmail` |

Aturan lain:
- Satu class satu file, nama file sama dengan nama class.
- Tulis tipe parameter dan tipe kembalian pada semua method baru.
- Controller tipis: validasi, panggil service, bentuk respons. Logika bisnis masuk ke `app/Saw` (atau service baru di `app/<Domain>`).
- Jangan menulis angka kebijakan (bobot, ambang, rating) di kode. Taruh di `config/saw.php`.
- Pakai `config()` di kode aplikasi, `env()` hanya di file `config/*.php`.
- Pakai Eloquent atau query builder dengan parameter terikat, jangan menyambung string SQL.
- Keluaran Blade pakai `{{ }}` (otomatis di-escape). `{!! !!}` hanya untuk HTML yang Anda buat sendiri.

### 11.3 Database

- Nama tabel: `snake_case`, tunggal, bahasa Indonesia (`mahasiswa`, `penilaian`, `hasil_penilaian`, `jadwal`).
- Kolom: `snake_case`. Foreign key `<tabel>_id` (`mahasiswa_id`). Boolean tanpa awalan `is_` bila sudah kata sifat/kerja (`selesai`).
- Nama file migration: `YYYY_MM_DD_NNNNNN_<aksi>_<tabel>_table.php` dibuat dengan `php artisan make:migration`. Migration yang sudah dijalankan di staging atau production tidak boleh diedit, buat migration baru.
- Selalu tulis `down()` yang membalik `up()`.

### 11.4 Route dan JSON

- URL huruf kecil, kata dipisah tanda hubung: `/hasil-saw/calculate`, `/dashboard/data-mahasiswa`.
- Endpoint JSON mengembalikan `{ "code": <angka>, "message": "<teks Indonesia>", "data": ... }` lewat `Controller::api()`. Jangan membuat bentuk respons lain.
- Pesan untuk pengguna dalam bahasa Indonesia, sopan, tanpa istilah teknis.

### 11.5 JavaScript, CSS, dan Blade

| Elemen | Aturan | Contoh |
|---|---|---|
| File JS dan CSS | `kebab-case`, nama sama dengan halamannya | `data-mahasiswa.js`, `data-mahasiswa.css` |
| Fungsi dan variabel JS | `camelCase` | `tampilkanDaftar()`, `loginButton` |
| Konstanta JS | `UPPER_SNAKE_CASE` | |
| Class dan id CSS | `kebab-case` | `.content-panel`, `#login-form` |
| File Blade | `kebab-case.blade.php`, dikelompokkan per folder halaman | `dashboard/data-mahasiswa.blade.php` |

- Semua panggilan ke server lewat `apiFetch()` di `api.js` (sudah mengurus CSRF dan sesi habis). Jangan memakai `fetch` langsung.
- Data dari server yang ditulis ke `innerHTML` harus lewat `escapeHtml()`.
- Satu halaman satu file JS dan satu file CSS. Gaya yang dipakai bersama diletakkan di layout.

### 11.6 Komentar

Komentar tidak ditulis secara default. Kode harus menjelaskan dirinya lewat nama yang baik. Komentar hanya ditulis bila kode tidak bisa menjelaskan **alasannya**.

Boleh:
- Aturan bisnis yang tidak kentara, atau rujukan ke naskah/tiket. Contoh: `// threshold is checked on the unrounded score, as the legacy system did`.
- Penyiasatan untuk bug atau keterbatasan library.
- Keputusan trade-off atau performa yang disengaja.
- Peringatan tentang kasus tepi yang nyata.

Dilarang:
- Mengulang isi kode (`// tambah 1 ke counter`).
- Banner pemisah bagian (`=====`, `-----`, seni ASCII).
- Catatan perubahan atau penulis (`// ditambah oleh ...`, `// versi baru`). Itu tempatnya di pesan commit.
- Kode yang dikomentari. Hapus saja, riwayatnya ada di git.
- Menceritakan edit yang baru dibuat (`// diubah sesuai permintaan`).
- Blok header file berisi penulis, tanggal, deskripsi.

Aturan format:
- Komentar **satu baris maksimal**. Kalau butuh lebih, ubah kodenya (pecah fungsi, ganti nama).
- **Bahasa komentar: Inggris**, selalu.
- Docblock hanya untuk API publik dan hanya satu baris ringkasan, kecuali arti parameter memang ambigu. Method private: tanpa docblock. Jangan menambah `@param`/`@return` yang hanya mengulang tanda tangan method.
- Jika komentar menjelaskan APA yang dilakukan kode, ganti nama variabel atau fungsinya.

Contoh benar dan salah:

```php
// salah: mengulang kode
// loop semua penilaian
foreach ($daftarPenilaian as $penilaian) { ... }

// benar: menjelaskan alasan
// status uses the unrounded score so a value of exactly 0.7 stays compliant
if ($skorStandarMentah < config('saw.ambang_peringatan')) { ... }
```

Catatan: aturan komentar ini hanya untuk file kode. Dokumen (README, panduan) dan pesan commit sebaliknya harus eksplisit dan lengkap: langkah bernomor, perintah yang bisa dijalankan, dan hasil yang diharapkan.

### 11.7 Test

- Satu file test per area: `<Area>ApiTest.php` untuk endpoint, `<Class>Test.php` untuk unit.
- Nama method: `test_<perilaku_dalam_bahasa_indonesia>`, contoh `test_hapus_jadwal`.
- Setiap perubahan pada aturan SAW wajib lolos `SawGoldenTest`. Jika angka acuan memang harus berubah (Tahap B), buat ulang fixture lewat bagian 8 dan jelaskan alasannya di pesan commit.
- Jalankan `php artisan test` sebelum setiap push.
