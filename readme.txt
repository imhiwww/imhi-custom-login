=== Imhi Custom Login ===
Contributors: imanhimawan
Tags: login, custom login, security, secure, admin, url, rename, hide login, brute force, rate limit, xmlrpc, cache bypass
Requires at least: 5.0
Tested up to: 6.7
Requires PHP: 8.2
Stable tag: 2.0.2
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Amankan pintu masuk situs WordPress Anda. Sembunyikan wp-admin, cegah Brute Force, dan optimalkan kompatibilitas Cache dengan arsitektur sekelas Enterprise.

== Description ==

Plugin **Imhi Custom Login 2.0** dari **Imhiwww Studio** adalah solusi keamanan *all-in-one* yang ringan, modern, dan sangat berorientasi pada performa. 

Bosan dengan URL login default (`/wp-admin` atau `/wp-login.php`) yang terus-menerus digempur oleh *hacker* dan *bot*? Plugin ini memungkinkan Anda mengubahnya menjadi URL kustom rahasia (contoh: `/masuk-aman`), sekaligus memberikan lapisan keamanan esensial tanpa membebani *server*.

**Fitur Utama:**

* **Sembunyikan Pintu Depan & Samping:**
    Akses ke `/wp-admin` dan `/wp-login.php` akan secara otomatis dialihkan ke halaman 404 tema Anda secara instan (tanpa *redirect loop*).
* **Cache-Safe & Performa Tinggi (Baru di V2):**
    Berbeda dengan plugin lain, Imhi Custom Login dioptimalkan penuh untuk *server* modern. Secara otomatis mengirimkan *header* Anti-Cache untuk LiteSpeed, WP Rocket, dan Cloudflare di halaman login Anda agar tidak terjadi *error* gagal *login*.
* **Proteksi Brute Force (Rate Limiter):**
    Pasang "gembok baja" di halaman login kustom Anda. Blokir IP *address* (termasuk yang berada di balik proxy/CDN) yang mencoba login gagal berkali-kali. Atur batas percobaan dan durasi blokir sesuai kebutuhan.
* **Tutup Pintu Belakang (XML-RPC):**
    Bukan sekadar *filter* biasa. Kami memblokir `xmlrpc.php` secara agresif dari tingkat *header* (menghapus X-Pingback) hingga eksekusi *file* langsung (menghasilkan *error* 403 Forbidden).
* **UI/UX Dashboard Modern:**
    Pengaturan kini jauh lebih rapi dengan sistem Tab (General, Security, Developer), *toggle switch* interaktif, dan desain bersih ala aplikasi *SaaS*.
* **Fitur Reset Aman:**
    Ingin kembali ke pengaturan *default*? Cukup kosongkan *slug* kustom di halaman pengaturan dan simpan. Semuanya akan kembali normal seketika.

Dibangun dengan arsitektur **Clean Code (SOLID, Namespace, PSR-4)** dan membutuhkan **PHP 8.2+**, menjadikan plugin ini pilihan utama bagi *developer* maupun pemilik bisnis yang menginginkan stabilitas maksimal.

== Installation ==

1.  Upload folder `imhi-custom-login` ke direktori `/wp-content/plugins/`.
2.  Aktifkan plugin melalui menu 'Plugins' di WordPress.
3.  Buka menu **Pengaturan > Imhi Login**.
4.  Masukkan 'URL Login Baru' yang Anda inginkan (misal: `masuk-area-51`).
5.  Atur opsi keamanan tambahan (sangat disarankan untuk mengaktifkan Proteksi Brute Force & mematikan XML-RPC).
6.  Klik tombol **Simpan Konfigurasi**.
7.  **WAJIB & KRUSIAL:** Buka **Pengaturan > Permalink** dan klik tombol **Simpan Perubahan** satu kali (Anda tidak perlu mengubah opsi apa pun). Ini untuk memperbarui *routing/rewrite rules* situs Anda.
8.  Selesai! Coba akses URL login baru Anda di *browser incognito*.

== Frequently Asked Questions ==

= Apa yang terjadi jika saya lupa URL kustom saya? =

Anda harus menonaktifkan plugin secara manual. Cara termudah adalah login ke cPanel/FTP Anda, buka folder `/wp-content/plugins/` dan ganti nama folder `imhi-custom-login` menjadi `imhi-custom-login-off`. Ini akan memaksa WordPress menonaktifkan plugin dan mengembalikan login *default* ke `/wp-login.php`.

= Kenapa saya dapat error 404 (Not Found) setelah menyimpan URL baru? =

Anda kemungkinan besar lupa melakukan **Langkah 7** di bagian instalasi. Anda **wajib** melakukan *flush rewrite rules* dengan cara mengunjungi **Pengaturan > Permalink** dan mengklik **Simpan Perubahan** satu kali.

= Apakah plugin ini bentrok dengan LiteSpeed Cache atau WP Rocket? =

**Tidak.** Di versi 2.0, kami telah menanamkan *header* Bypass Cache khusus (`DONOTCACHEPAGE` dan `X-LiteSpeed-Cache-Control: no-cache`). Halaman login kustom Anda tidak akan di-*cache*, sehingga masalah gagal *login* karena form yang *stale* tidak akan terjadi.

= Apakah plugin ini bentrok dengan plugin keamanan lain (Wordfence, iThemes, dll)? =

Jika plugin keamanan Anda memiliki fitur "Hide Login" atau "Rename Login", **nonaktifkan** fitur tersebut di sana. Jangan menjalankan dua fitur penyembunyi *login* secara bersamaan. Fitur lain (seperti *firewall*, 2FA, atau *malware scan*) akan tetap berfungsi normal.

== Screenshots ==

1.  Halaman General: Mengatur URL Login Kustom dengan UI modern.
2.  Halaman Security & Brute Force: Pengaturan pemblokiran IP dan XML-RPC dengan toggle interaktif.
3.  Halaman Developer & Studio: Informasi mengenai Imhiwww Studio dan layanan digitalnya.

== Changelog ==

= 2.0.3 (April 2026) =
* **Hotfix:** Perbaikan kode yang keliru pada rilis 2.0.2

= 2.0.2 (April 2026) =
* **Patch:** Menghilangkan notifikasi *default* "Settings saved" ganda bawaan WordPress agar UI dasbor tetap bersih.

= 2.0.1 (April 2026) =
* **Patch:** Koreksi *username* dan URL endpoint API GitHub untuk memastikan sistem Auto-Updater berjalan lancar.

= 2.0.0 (April 2026) =
* [Major Update] Arsitektur kode direfaktor total menggunakan standar OOP (SOLID), Namespace, Strict Types, dan PSR-4 Autoloading.
* [Penting] Syarat minimal versi PHP dinaikkan menjadi PHP 8.2 untuk performa maksimal.
* [Baru] Dukungan penuh untuk *Cache Bypass* di level *server* (kompatibel dengan LiteSpeed, W3TC, WP Rocket, dan Cloudflare).
* [Baru] Desain Admin Dashboard dirombak menjadi sangat modern berbasis sistem Tab dan *toggle switch*.
* [Baru] Tambahan tab "Developer & Studio" khusus *branding* Imhiwww Studio.
* [Keamanan] Deteksi IP untuk proteksi Brute Force kini mendeteksi CDN seperti Cloudflare (`HTTP_CF_CONNECTING_IP`).
* [Keamanan] Pemblokiran XML-RPC yang lebih agresif dengan memutus *header* `X-Pingback`.
* [Perbaikan] Logika intersepsi URL dibuat jauh lebih cepat tanpa *overhead* eksekusi memori.

= 1.0.0 (November 2025) =
* Rilis awal plugin.
* Fitur dasar penyembunyian URL, *redirect* 404, rate limiter, dan blokir xmlrpc.php.

== Upgrade Notice ==

= 2.0.0 =
Pembaruan besar-besaran (Enterprise-grade Rewrite)! Harap perhatikan bahwa versi ini membutuhkan **minimal PHP 8.2**. Setelah melakukan *update*, Anda **WAJIB** mengunjungi halaman Pengaturan > Permalink lalu klik Simpan Perubahan agar sistem URL kustom tetap berjalan normal.