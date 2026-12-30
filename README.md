# Portal Berita Musik - Pemeliharaan Perangkat Lunak (Tubes PPL)

Aplikasi web **Portal Berita Musik** berbasis PHP & MySQL yang dipelihara secara terstruktur menggunakan tiga kategori pemeliharaan perangkat lunak (**Corrective**, **Adaptive**, dan **Perfective**) dengan alur *Model Change Mini-Cycle*.

## Anggota Tim & Pembagian Request Modification (MR)

| NIM | Nama | Akun GitHub | Kode MR | Kategori | Ringkasan Perubahan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 233040116 | Haekal Khadafy | `iamhaekal23` | **MR-02** & Docs | Adaptive & Dokumentasi | Eksternalisasi konfigurasi DB (`config/database.php`), `.gitignore` folder `vendor/`, eksplisit kolom `INSERT`, perbaikan tautan *case-sensitive*, penambahan `css/cetak.css` untuk mPDF, pengelolaan SCM/PR, serta penyusunan `README.md`. |
| 233040130 | Roy Martin Silaban | `roymss` | **MR-01A** | Corrective | Migrasi seluruh query ke Prepared Statements (`queryPrepared`), perbaikan bug kolom `id` menjadi `id_user` pada fitur *Remember Me*, validasi parameter integer (`halaman`, `id_musik`), dan penghapusan `or die(mysqli_error)`. |
| 233040123 | Fikri Lazuardi Fadilla | `FikriLazuardii` | **MR-01B** | Corrective | Proteksi sesi/role (`admin.php`, `cetak.php`, `ajax/ajax_cari.php`), sanitasi XSS (`e()`), validasi upload MIME asli & registrasi, penghapusan gambar lama (`unlink`), perbaikan *Remember Me*, serta perbaikan *live search* AJAX. |
| 233040121 | Azmii Rohmatullah | `azmiirohmatullah` | **MR-03** | Perfective (Refactoring) | Modularisasi `functions.php` ke folder `includes/`, ekstraksi guard autentikasi terpusat (`requireLogin`, `requireAdmin`, `requireAdminAjax`), konsolidasi & pembersihan CSS duplikat, serta perbaikan HTML pada `profile.php`. |
| 233040139 | Andhika Pramudya Syahputra | `anka1504` | **MR-04** | Perfective (Enhancement) | Pencarian multi-kolom (judul, jurnalis, konten, genre) & filter genre, halaman `detail.php`, kartu ringkasan statistik & perbaikan penomoran *pagination* admin, kolom edit genre + `<textarea>`, serta dokumentasi PHPDoc pada modul `includes/`. |

## Struktur Direktori

```text
Tubes-PPL-Maintenance/
├── ajax/                       # Endpoint live search AJAX khusus admin
├── assets/                     # Aset gambar statis tampilan
├── config/                     # Konfigurasi koneksi database (eksternal & env variable)
├── css/                        # Stylesheet terkonsolidasi (admin, auth, cetak, detail, form, index, profile)
├── img/                        # Gambar berita yang diunggah
├── includes/                   # Modul logika aplikasi (auth, berita, database, helpers, upload)
├── js/                         # Script live search halaman admin
├── admin.php                   # Dashboard pengelolaan berita (khusus admin)
├── cetak.php                   # Ekspor daftar berita ke PDF menggunakan mPDF
├── delete.php                  # Hapus berita dan file gambar terkait
├── detail.php                  # Halaman detail berita lengkap
├── functions.php               # Facade pemuat seluruh modul di includes/
├── index.php                   # Halaman utama portal berita musik
├── login.php                   # Halaman autentikasi pengguna
├── logout.php                  # Pengakhiran sesi dan penghapusan cookie
├── profile.php                 # Halaman profil pengguna
├── register.php                # Halaman registrasi pengguna baru
├── tambahData.php              # Form tambah berita (khusus admin)
├── ubah.php                    # Form perbarui berita & genre (khusus admin)
├── composer.json               # Definisi dependensi PHP (mpdf/mpdf)
└── pw2024_tubes_233040116.sql  # Skema & data awal database MySQL
```

## Prasyarat Lingkungan

* **PHP** 8.1 atau lebih baru (diuji pada PHP 8.3) dengan ekstensi `mysqli`, `fileinfo`, dan `gd` aktif.
* **MySQL / MariaDB** (misalnya melalui Laragon atau XAMPP).
* **Composer** untuk menginstal dependensi `mpdf/mpdf`.

## Cara Instalasi & Menjalankan Secara Lokal

1. **Clone repository:**

   ```bash
   git clone https://github.com/iamhaekal23/Tubes-PPL-Maintenance.git
   cd Tubes-PPL-Maintenance
   ```
2. **Instal dependensi Composer (mPDF):**

   ```bash
   composer install
   ```
3. **Siapkan database MySQL:**
   * Nyalakan layanan MySQL (Laragon/XAMPP).
   * Buat database baru bernama `pw2024_tubes_233040116`.
   * Impor file `pw2024_tubes_233040116.sql` ke dalam database tersebut.
4. **Konfigurasi koneksi lokal (opsional):**
   * Pengaturan bawaan memakai host `localhost`, user `root`, password kosong, dan database `pw2024_tubes_233040116`.
   * Jika kredensial MySQL di perangkat berbeda, salin `config/database.local.example.php` menjadi `config/database.local.php` lalu sesuaikan nilainya (file lokal otomatis diabaikan oleh Git).
5. **Jalankan server PHP lokal:**

   ```bash
   php -S localhost:8000
   ```
6. Buka browser dan akses `http://localhost:8000/login.php`.

## Alur Kerja Git (Workflow)

* *Baseline* awal perangkat lunak ditandai pada tag `v1.0-baseline`.
* Setiap *Request Modification* dikerjakan secara estafet pada *branch* terpisah sesuai kategori (`adaptive/*`, `corrective/*`, `perfective/*`, `docs/*`) dan digabungkan ke `main` melalui **Pull Request**.