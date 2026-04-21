<?php
/**
 * File Uninstal Imhi Custom Login.
 * * Dipanggil secara otomatis oleh WordPress ketika pengguna menghapus plugin.
 * File ini memastikan seluruh data, pengaturan, dan cache yang dibuat oleh 
 * Imhi Custom Login dibersihkan sepenuhnya dari database.
 *
 * @package Imhi\CustomLogin
 * @author  Iman Himawan (Imhiwww Studio)
 */

// Keamanan: Jika file ini dipanggil secara langsung bukan melalui WordPress, hentikan proses.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * 1. HAPUS PENGATURAN UTAMA
 * Menghapus array opsi 'imhi_login_settings' dari tabel wp_options.
 */
delete_option( 'imhi_login_settings' );

/**
 * 2. BERSIHKAN DATA TRANSIENT (CACHE)
 * Karena sistem Brute Force menyimpan catatan gagal login dan pemblokiran IP 
 * menggunakan transients, kita harus membersihkannya agar tidak memenuhi tabel wp_options.
 */
global $wpdb;

// Mencari dan menghapus semua transient yang diawali dengan 'imhi_rl_' (Rate Limit)
$wpdb->query( 
    $wpdb->prepare( 
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", 
        '_transient_imhi_rl_%', 
        '_transient_timeout_imhi_rl_%' 
    ) 
);

/**
 * 3. RESET REWRITE RULES
 * Memastikan aturan URL kustom dihapus dan WordPress kembali 
 * menggunakan struktur URL standar (wp-login.php).
 */
flush_rewrite_rules();