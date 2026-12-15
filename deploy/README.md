# Panduan Deployment Tiketin ke Azure dan Vercel

Tiketin berjalan di [tiketin-quis-pbkk-c.vercel.app](https://tiketin-quis-pbkk-c.vercel.app/). Vercel menyajikan CSS, favicon, dan `robots.txt`. Permintaan untuk halaman seperti katalog, login, dan dashboard diteruskan ke Azure lewat aturan *rewrite*. CodeIgniter merender halaman, menangani sesi dan transaksi, serta mengakses database SQLite di Azure.

| Komponen | Konfigurasi yang dipakai |
|---|---|
| Frontend | Vercel Hobby, proyek `tiketin-quis-pbkk-c` |
| Backend | Azure for Students, App Service **Free F1**, Linux, PHP 8.4 |
| Region Azure | East Asia |
| Resource group | `rg-tiketin-pbkk` |
| Database | SQLite di `/home/site/tiketin-data/tiketin.sqlite` |

Resource group tersebut berisi Web App dan App Service Plan F1. SQLite memakai penyimpanan App Service yang sama, sehingga konfigurasi ini tidak memerlukan layanan database terkelola atau kredit Azure Student. Azure menampilkan estimasi **Free** saat resource dibuat. F1 punya kuota, termasuk 60 menit CPU per hari dan 1 GB penyimpanan. Jika kuota CPU atau bandwidth terlampaui, Azure menghentikan aplikasi sampai kuotanya reset. [Harga Azure App Service Linux](https://azure.microsoft.com/en-us/pricing/details/app-service/linux/) · [Kuota Azure App Service](https://learn.microsoft.com/en-us/azure/app-service/web-sites-monitor) · [Vercel Hobby](https://vercel.com/docs/plans/hobby)

## 1. Buat Web App di Azure

1. Masuk ke [Azure Portal](https://portal.azure.com/) dengan akun akademik. Buka **App Services → Create → Web App**.
2. Pilih subscription **Azure for Students**. Buat atau pilih resource group `rg-tiketin-pbkk`. Untuk deployment baru, gunakan nama Web App yang tersedia.
3. Pilih **Publish: Code**, **Runtime stack: PHP 8.4**, **Operating System: Linux**, dan **Region: East Asia**. Pilih **Free F1** secara eksplisit di **Pricing plan**. Saat region diganti, periksa kembali pilihan paket karena portal sempat mengembalikannya ke Basic B1.
4. Di **Review + create**, pastikan ringkasan menunjukkan **SKU Free** dan **Estimated price: Free**. Saat deployment ini dibuat, **Application Insights** dan **Continuous deployment** dimatikan. Klik **Create**, lalu **Go to resource**.
5. Catat **Default domain** pada halaman **Overview**. Salin hostname lengkap karena Azure bisa menambahkan sufiks unik dan nama region.

Pada subscription yang dipakai saat deployment, West US 3 ditolak oleh kebijakan region dan Southeast Asia menampilkan kuota F1 `0`. East Asia berhasil dibuat. Ketersediaannya bergantung pada subscription dan region.

## 2. Siapkan paket deployment dari proyek

Siapkan **Git, Python 3, PHP, dan Composer**. Jalankan dari root `QUIS-PBKK-C` di PowerShell. Jika men-deploy ke Web App baru, ganti `$azureOrigin` dengan **Default domain** yang baru.

```powershell
$azureOrigin = 'https://tiketin-quis-pbkk-c-hwfmhkaeb4eydub7.eastasia-01.azurewebsites.net'
$output = Join-Path $env:TEMP 'tiketin-deployment'
python .\deploy\package.py $azureOrigin --output $output
```

| Hasil | Isi | Tujuan upload |
|---|---|---|
| `tiketin-azure.zip` | CodeIgniter, dependensi Composer, `public/`, `startup.sh`, dan `default.conf` | Kudu Deployments di Azure |
| `tiketin-vercel.zip` | Aset statis di `public/` dan `vercel.json` yang mengarah ke `$azureOrigin` | Vercel Drop |

[`package.py`](package.py) membaca file aplikasi dari checkout proyek, memasang dependensi produksi, dan menormalkan `startup.sh` ke format LF untuk Linux. Paket Azure mengecualikan `.env` lokal dan dump MySQL. Pengaturan produksi dimasukkan langsung ke Azure pada langkah berikutnya.

## 3. Konfigurasi dan deploy backend Azure

1. Buka Web App, lalu **Settings → Environment variables → App settings**. Tambahkan variabel berikut dengan ejaan yang sama, klik **Apply**, lalu konfirmasi penyimpanan.

   | Nama | Nilai |
   |---|---|
   | `CI_ENVIRONMENT` | `production` |
   | `app_baseURL` | `https://<default-domain-azure>/` saat uji backend awal. Ganti dengan URL Vercel setelah frontend terbit. |
   | `cookie_secure` | `true` |
   | `TIKETIN_SQLITE_PATH` | `/home/site/tiketin-data/tiketin.sqlite` |
   | `TIKETIN_ADMIN_PASSWORD` | Kata sandi acak untuk admin awal, minimal 16 karakter |
   | `TIKETIN_WEBHOOK_SECRET` | Secret acak terpisah untuk tanda tangan webhook, minimal 32 karakter |

   Simpan kata sandi dan secret di **App settings**. Seeder membuat kata sandi admin dari `TIKETIN_ADMIN_PASSWORD` saat database pertama kali diinisialisasi. Mengubah variabel ini sesudahnya tidak mereset kata sandi yang tersimpan di database. Kredensial demo pada README utama berlaku untuk setup lokal.

2. Buka **Development Tools → Advanced Tools → Go** untuk masuk ke Kudu. Buka **Deployments**, pilih `tiketin-azure.zip`, klik **Deploy**, lalu tunggu status **Deployment Successful**. Deployment ini memakai unggah ZIP melalui browser karena Cloud Shell dinonaktifkan pada tenant kampus. [Dokumentasi deploy ZIP Azure](https://learn.microsoft.com/en-us/azure/app-service/deploy-zip)
3. Di **Settings → Configuration → Stack settings**, isi **Startup command** berikut, lalu klik **Apply**. Pastikan **HTTPS only** aktif di **General settings**.

   ```bash
   bash /home/site/wwwroot/startup.sh
   ```

4. Saat App Service mulai, [`startup.sh`](../startup.sh) menjalankan migrasi CodeIgniter. Pada startup pertama, script juga mengisi data demo ke file SQLite baru. Pada startup selanjutnya, script menjalankan migrasi yang masih tertunda pada file yang sama. Script memasang [`default.conf`](../default.conf) agar Nginx menggunakan `public/` sebagai web root dan mengarahkan permintaan halaman ke `public/index.php`. [Konfigurasi PHP di Azure App Service](https://learn.microsoft.com/en-us/azure/app-service-web/web-sites-php-configure)
5. Buka **Default domain** Azure. Pastikan beranda dan katalog `/events` tampil sebelum melanjutkan ke Vercel.

## 4. Deploy frontend ke Vercel

1. Masuk ke [Vercel](https://vercel.com/) dan pilih workspace **Hobby**. Pilih **Create New → Project**, lalu **Choose a file to deploy**. Unggah `tiketin-vercel.zip`. Menu ini juga tersedia lewat [Vercel Drop](https://vercel.com/drop).
2. Masukkan nama proyek, pilih **Deploy**, dan selesaikan verifikasi akun jika Vercel memintanya. Tunggu status **Deployed to Production**, lalu buka URL dari **Visit Deployment**.
3. Kembali ke **Azure → App Service → Environment variables**, ubah `app_baseURL` ke URL produksi Vercel dengan garis miring di akhir. Untuk Tiketin, nilainya `https://tiketin-quis-pbkk-c.vercel.app/`. Klik **Apply** dan tunggu backend selesai memuat ulang. Dengan pengaturan ini, tautan, formulir, dan redirect CodeIgniter memakai domain Vercel yang sama dengan browser.
4. Buka ulang situs Vercel. `vercel.json` sudah memuat alamat backend yang dimasukkan saat membuat paket. Jika hostname backend berubah, buat ulang ZIP Vercel dengan hostname baru dan upload ke proyek yang sudah ada. [Vercel Drop](https://vercel.com/changelog/vercel-drop) · [External rewrites Vercel](https://vercel.com/docs/routing/rewrites)

## 5. Verifikasi hasil deployment

| Yang dicek | Hasil yang diharapkan |
|---|---|
| `/` dan `/events` | Beranda dan katalog menampilkan data acara serta poster |
| `/assets/css/tiketin.css` | CSS dimuat dari domain Vercel |
| `/login` | Form login menuju `/auth/login` pada domain Vercel |
| Login sebagai `admin@tiketin.id` | Berhasil masuk ke `/admin/dashboard` dengan kata sandi produksi |

Saat deployment awal, beranda, katalog, poster, CSS, dan login admin berhasil diuji lewat URL Vercel. Empat tes integrasi lokal juga lulus dengan 30 assertion. Tes mencakup booking, simulasi pembayaran, e-ticket, check-in QR, serta ekspor PDF dan Excel.

## 6. Deploy ulang dan tangani gangguan

- **Deploy ulang backend**. Buat ulang `tiketin-azure.zip`, unggah melalui **Kudu → Deployments**, lalu cek log dan URL publik. File SQLite berada di luar `wwwroot`. Untuk mempertahankan data antar-deploy, gunakan Web App dan `TIKETIN_SQLITE_PATH` yang sama. Untuk pindah Web App, siapkan salinan database terlebih dahulu.
- **Deploy ulang frontend**. Buat ulang `tiketin-vercel.zip`, lalu pilih **Deploy to an existing project instead** di Vercel Drop. Pilih proyek Tiketin yang sudah ada supaya URL produksinya tetap sama.
- **Jika muncul “The service is unavailable”**. Buka **Default domain** Azure langsung. Jika Azure juga gagal, periksa **Diagnose and solve problems → Web App Down**, kuota F1, dan log runtime bila tersedia. Pada gangguan yang terjadi setelah deployment awal, backend dan Vercel sama-sama menampilkan pesan itu meski status Web App di portal menunjukkan `Running`. Setelah **Overview → Restart**, beranda dan katalog Vercel kembali tampil. Penyebab awal gangguan belum terkonfirmasi. [Panduan diagnosis HTTP 502/503 Azure](https://learn.microsoft.com/en-us/troubleshoot/azure/app-service/troubleshoot-http-502-http-503)
