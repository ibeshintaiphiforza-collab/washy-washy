# Panduan Deploy — Washy Washy

Aplikasi ini siap di-deploy sebagai container Docker. Repositori sudah berisi
`Dockerfile`, `railway.json`, dan `render.yaml`, jadi platform bisa langsung
membangun dan menjalankannya.

- **Railway** — paling cepat untuk Laravel, MySQL tersedia di paket gratis, HTTPS otomatis.
- **Render** — alternatifnya; `render.yaml` sudah disiapkan.

---

## Bagian 1 — Unggah kode ke GitHub

Platform deploy membaca kode dari repositori GitHub, jadi ini langkah pertama.
Jalankan dari folder proyek.

### 1.1 Buat repositori kosong di GitHub

Buka <https://github.com/new>, beri nama misalnya `washy-washy`, **jangan** centang
"Add a README" (repositori harus kosong), lalu klik **Create repository**.

### 1.2 Kirim kode dari komputer Anda

Ganti `USERNAME` dengan username GitHub Anda.

```powershell
git remote add origin https://github.com/USERNAME/washy-washy.git
```

```powershell
git branch -M main
```

```powershell
git push -u origin main
```

Kalau diminta login, gunakan **Personal Access Token** sebagai password
(GitHub → Settings → Developer settings → Personal access tokens → Fine-grained
tokens, beri akses **Contents: Read and write** pada repo tersebut).

---

## Bagian 2 — Deploy ke Railway

### 2.1 Buat proyek

1. Buka <https://railway.app> dan masuk dengan akun GitHub.
2. Klik **New Project** → **Deploy from GitHub repo**.
3. Pilih repositori `washy-washy`. Railway akan mulai membangun image dari
   `Dockerfile` (proses ini memakan 3–6 menit pada deploy pertama).

### 2.2 Tambahkan database MySQL

1. Di halaman proyek, klik **New** → **Database** → **Add MySQL**.
2. Railway membuat service MySQL dan menyediakan variabel `MYSQL_URL`.

### 2.3 Sambungkan database ke aplikasi

Buka service web Anda → tab **Variables** → **New Variable** → **Add Reference**,
lalu pilih service MySQL dan tambahkan variabel berikut:

| Nama variabel | Nilai |
|---|---|
| `MYSQL_URL` | `${{MySQL.MYSQL_URL}}` |

Nama di dalam `${{...}}` **harus persis sama** dengan nama service MySQL di
proyek Railway Anda. Kalau service-nya Anda beri nama lain (mis. `washy-washy-db`,
`mysql`, `MySQL-1`), sesuaikan: `${{nama-service-anda.MYSQL_URL}}`.

> **Hapus dulu variabel `DB_HOST` kalau ada.** Kalau `DB_HOST` masih terpasang
> dan menunjuk service yang tidak eksis, nilainya menjadi kosong dan menimpa
> kredensial dari `MYSQL_URL` — aplikasi lalu gagal dengan
> `SQLSTATE[HY000] [2002] No such file or directory (Host: )`.
> Biarkan **hanya** `MYSQL_URL` yang mengurus database.

`config/database.php` sudah membaca `MYSQL_URL` secara otomatis, jadi kredensial
database tidak perlu diisi satu per satu.

### 2.4 Isi variabel aplikasi

Masih di tab **Variables**, tambahkan satu per satu:

| Nama | Nilai |
|---|---|
| `APP_NAME` | `Washy Washy` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | hasil `php artisan key:generate --show` (lihat 2.5) |
| `APP_LOCALE` | `id` |
| `APP_FALLBACK_LOCALE` | `en` |
| `APP_TIMEZONE` | `Asia/Jakarta` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `warning` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `FILESYSTEM_DISK` | `public` |
| `SEED_DATABASE` | `true` |

`APP_URL` **tidak perlu diisi** — Railway menyediakan `RAILWAY_PUBLIC_DOMAIN`
dan aplikasi sudah dikonfigurasi mempercayai proxy platform, sehingga URL
yang di-generate otomatis memakai HTTPS.

### 2.5 Buat APP_KEY

Jalankan di komputer Anda, lalu salin keluarannya ke variabel `APP_KEY`:

```powershell
php artisan key:generate --show
```

Nilainya berbentuk `base64:...`. **Simpan nilai ini** — kalau berubah saat
redeploy, semua sesi login akan terputus.

### 2.6 Buka domain publik

1. Buka service web → tab **Settings** → bagian **Networking**.
2. Klik **Generate Domain**. Railway memberi alamat seperti
   `washy-washy-production.up.railway.app`.
3. Buka alamat itu di browser — halaman login Washy Washy akan muncul.

### 2.7 Yang terjadi otomatis saat start

`docker/entrypoint.sh` menjalankan urutan ini setiap container dinyalakan:

1. Menyesuaikan port nginx dengan `$PORT` dari Railway.
2. Menunggu MySQL siap menerima koneksi.
3. Menjalankan migrasi (`php artisan migrate --force`).
4. Mengisi data awal — karena `SEED_DATABASE=true`, ikut terisi
   15 pelanggan, 12 layanan, dan 34 order contoh.
5. Membangun cache config/route/view untuk performa.

---

## Bagian 3 — Verifikasi setelah deploy

Buka domain Railway Anda, lalu:

| Yang diperiksa | Hasil yang diharapkan |
|---|---|
| Halaman login | Tampil dengan panel navy "Washy Washy" |
| Login `admin` / `password` | Masuk ke dashboard berisi grafik & angka |
| Login `kasir` / `password` | Dashboard tanpa grafik pendapatan, tanpa menu Laporan |
| Login `operator` / `password` | Hanya Dashboard, Order, dan Papan Produksi |
| `/up` | Membalas `200 OK` (health check platform) |
| Dashboard | Angka cocok dengan isi database, bukan nol |

---

## Bagian 4 — Sebelum dipakai untuk data nyata

Deploy di atas mengisi **data contoh** supaya dashboard langsung ada isinya.
Untuk penggunaan sungguhan:

1. **Matikan data contoh.** Ubah variabel `SEED_DATABASE` menjadi `false`,
   lalu redeploy. Entrypoint hanya akan mengisi master data wajib (role,
   permission, outlet, dan 3 akun demo).
2. **Ganti password akun demo.** Masuk sebagai `admin`, buka
   **Pengguna**, ubah password `admin`, `kasir`, dan `operator`.
   Hapus akun yang tidak dipakai.
3. **Bersihkan riwayat contoh.** Kalau database sudah terlanjur terisi
   data contoh, jalankan migrasi bersih dari tab **Shell** service:

   ```bash
   php artisan migrate:fresh --seed --force
   ```

   Ini menghapus seluruh data. Jalankan **hanya** saat belum ada data nyata.
4. **Isi profil outlet.** Buka **Outlet**, lengkapi nama, alamat, telepon,
   dan unggah logo — semuanya tercetak di nota pelanggan.
5. **Atur pajak & format invoice** di tab **Transaksi** pada halaman Outlet.

---

## Bagian 5 — Deploy ke Render (alternatif)

1. Buka <https://render.com> → **New** → **Blueprint**.
2. Hubungkan repositori `washy-washy`. Render membaca `render.yaml`.
3. Render membuat web service + MySQL, dan menyambungkan kredensialnya
   otomatis lewat `fromDatabase`.
4. Klik **Apply**. Deploy pertama berjalan sekitar 5–8 menit.

Catatan: MySQL di Render hanya tersedia pada paket berbayar di sebagian
wilayah. Kalau paket gratis yang dipakai, gunakan Railway (Bagian 2) atau
siapkan MySQL dari penyedia lain dan isi variabel `DB_HOST`, `DB_PORT`,
`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` secara manual.

---

## Bagian 6 — Menjalankan lokal dengan Docker

Kalau Docker terpasang di komputer Anda:

```powershell
docker build -t washy-washy .
```

```powershell
docker run --rm -p 8080:8080 -e APP_KEY="base64:HASIL_KEY_GENERATE" -e APP_ENV=production -e APP_DEBUG=false -e DB_HOST=host.docker.internal -e DB_PORT=3306 -e DB_DATABASE=washy_washy_php -e DB_USERNAME=root -e DB_PASSWORD= washy-washy
```

Buka <http://localhost:8080>.

---

## Pemecahan masalah

**Halaman 500 setelah deploy**
Buka tab **Deployments → View Logs**. Penyebab tersering:
`APP_KEY` kosong, atau `MYSQL_URL` belum direferensikan (langkah 2.3).

**"SQLSTATE[HY000] [2002] No such file or directory" dengan `Host:` kosong**

Ini penyebab kegagalan yang paling sering, dan gejalanya khas: log
menampilkan `Connection: mysql, Host: , Port: 3306` — host-nya benar-benar
kosong. Artinya aplikasi sama sekali tidak menerima kredensial database.

Penyebabnya: variabel `DB_HOST` (atau `DB_URL`/`MYSQL_URL`) **ada** tetapi
isinya kosong, karena referensinya menunjuk service yang tidak eksis —
misalnya `${{washy-washy-db.DB_URL}}` padahal service database Anda bernama
lain. Laravel memperlakukan "variabel ada" sebagai "sudah diisi", sehingga
nilai kosong menimpa default.

Perbaikan:

1. Buka service web → **Variables**. **Hapus** variabel `DB_HOST`, `DB_PORT`,
   `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` kalau ada.
2. Tambahkan satu variabel: `MYSQL_URL` = `${{NAMA_SERVICE_MYSQL_ANDA.MYSQL_URL}}`.
   Nama service harus persis sama dengan yang terlihat di kanvas proyek.
3. Pastikan nama service MySQL tidak mengandung spasi atau tanda hubung yang
   salah ketik.
4. Redeploy.

Cara cepat memastikan: di tab **Variables** service web, nilai `MYSQL_URL`
harus tampil sebagai URL lengkap `mysql://...`, bukan kosong atau
`${{...}}` mentah.

**"SQLSTATE[HY000] [2002] Connection refused"**

Container aplikasi berjalan sebelum MySQL siap, atau host-nya salah. Entrypoint
sudah menunggu sampai 120 detik dan akan **menghentikan container dengan pesan
jelas** kalau host tidak diketahui — jadi kalau Anda melihat pesan
`[entrypoint] FATAL: host database tidak diketahui`, itu memang perintah untuk
memperbaiki variabel seperti di atas, bukan masalah jaringan.

**Gambar/logo tidak muncul**
Jalankan dari tab **Shell**:

```bash
php artisan storage:link
```

**Tampilan polos tanpa CSS**
Aset Vite gagal ter-build. Periksa log build Docker pada tahap `assets` —
biasanya karena `package-lock.json` tidak ikut ter-commit.
