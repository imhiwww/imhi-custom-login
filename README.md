# Imhi Custom Login 

<div align="center">
  <p><strong>Solusi keamanan WordPress <i>all-in-one</i> tingkat Enterprise. Sembunyikan wp-admin, cegah Brute Force, dan optimalkan kompatibilitas Cache.</strong></p>
  <p>Dikembangkan dengan ❤️ oleh <a href="https://imhiwww.com">Imhiwww Studio</a></p>
</div>

---

## Deskripsi

Bosan dengan URL login *default* (`/wp-admin` atau `/wp-login.php`) yang terus-menerus digempur oleh *hacker* dan *bot*? 

**Imhi Custom Login 2.0** memungkinkan Anda mengubahnya menjadi URL kustom rahasia (contoh: `/masuk-aman`), sekaligus memberikan lapisan keamanan esensial tanpa membebani *server*. Dibangun menggunakan standar *Clean Code* (SOLID, Namespace, PSR-4) khusus untuk performa tinggi.

## Fitur Utama

* **Sembunyikan Pintu Depan & Samping** Akses ke `/wp-admin` dan `/wp-login.php` akan secara otomatis dialihkan ke halaman `404 Not Found` tema Anda secara instan tanpa *redirect loop*.
* ⚡ **Cache-Safe & Performa Tinggi** Dioptimalkan penuh untuk *server* modern. Secara otomatis mengirimkan *header* Anti-Cache (`DONOTCACHEPAGE` & `X-LiteSpeed-Cache-Control`) untuk LiteSpeed, WP Rocket, dan Cloudflare agar tidak terjadi *error* gagal login.
* **Proteksi Brute Force (Rate Limiter)** Blokir alamat IP (termasuk yang berada di balik proxy/CDN seperti Cloudflare) yang mencoba login gagal berkali-kali. Atur batas percobaan dan durasi blokir sesuai kebutuhan keamanan klien Anda.
* **Tutup Pintu Belakang (XML-RPC)** Memblokir `xmlrpc.php` secara agresif dari tingkat *header* (menghapus `X-Pingback`) hingga eksekusi *file* langsung (menghasilkan *error* 403 Forbidden).
* **UI/UX Dashboard Modern** Pengaturan rapi dengan sistem Tab, *toggle switch* interaktif, dan desain bersih ala aplikasi SaaS.

## 🛠️ Syarat Sistem

* **WordPress:** Versi 5.0 atau lebih baru
* **PHP:** Versi 8.2 atau lebih baru *(Wajib untuk standar OOP modern)*

## 📥 Panduan Instalasi

1. Download file `.zip` dari halaman [Releases](../../releases/latest).
2. Login ke dashboard WordPress Anda.
3. Buka menu **Plugins > Add New > Upload Plugin**.
4. Unggah file `.zip` yang sudah diunduh dan klik **Install Now**, lalu **Activate**.
5. Buka menu **Pengaturan > Imhi Login**.
6. Masukkan **URL Login Baru** yang Anda inginkan (misal: `area-rahasia`).
7. Atur opsi keamanan tambahan (Aktifkan Proteksi Brute Force & matikan XML-RPC).
8. Klik tombol **Simpan Konfigurasi**.
9. **LANGKAH WAJIB:** Buka menu **Pengaturan > Permalink** lalu klik tombol **Simpan Perubahan** satu kali (tanpa mengubah opsi apa pun) untuk memperbarui struktur *routing* situs Anda.

## FAQ (Pertanyaan Umum)

**Q: Apa yang terjadi jika saya lupa URL kustom saya?** A: Anda bisa menonaktifkan plugin melalui cPanel/FTP. Buka `/wp-content/plugins/` dan ubah nama folder `imhi-custom-login` menjadi `imhi-custom-login-off`. Ini akan mengembalikan login ke *default* `/wp-login.php`.

**Q: Kenapa saya mendapat error 404 setelah menyimpan URL baru?** A: Anda terlewat Langkah 9 pada panduan instalasi. Anda **wajib** melakukan *flush rewrite rules* dengan mengunjungi **Pengaturan > Permalink** dan klik **Simpan Perubahan**.

---

<div align="center">
  <strong>Butuh Jasa Pembuatan Website, SEO, atau Google Ads?</strong><br>
  Kunjungi <a href="https://imhiwww.com">Imhiwww Studio</a> untuk mendominasi pasar digital Anda dengan strategi yang berorientasi pada ROI.
</div>