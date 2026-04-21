<?php
/**
 * Plugin Name:       Imhi Custom Login
 * Plugin URI:        https://imhiwww.com/plugins/imhi-custom-login
 * Description:       Sistem keamanan tingkat lanjut untuk menyembunyikan URL login, proteksi brute force, dan optimasi akses admin.
 * Version:           2.0.0
 * Author:            Iman Himawan
 * Author URI:        https://imanhimawan.com
 * License:           GPL v2 or later
 * Text Domain:       imhi-custom-login
 * Domain Path:       /languages
 * Requires PHP:      8.2
 *
 * @package           Imhi\CustomLogin
 */

namespace Imhi\CustomLogin;

// Cegah akses langsung ke file ini demi keamanan.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definisi Konstanta Utama Plugin.
 */
define( 'IMHI_LOGIN_VERSION', '2.0.0' );
define( 'IMHI_LOGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'IMHI_LOGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'IMHI_LOGIN_OPTION', 'imhi_login_settings' );

/**
 * PSR-4 Autoloader Sederhana (VERSI DIPERBAIKI)
 * Sekarang mendukung mapping sub-direktori tanpa batas.
 */
spl_autoload_register( function ( string $class ) {
	$prefix = __NAMESPACE__ . '\\';
	$base_dir = IMHI_LOGIN_PATH;

	// Pastikan class yang dipanggil menggunakan namespace milik plugin ini.
	if ( strncmp( $prefix, $class, strlen( $prefix ) ) !== 0 ) {
		return;
	}

	// Ambil nama class relatif (Contoh: "Includes\Services\Xmlrpc_Blocker")
	$relative_class = substr( $class, strlen( $prefix ) );
	$parts = explode( '\\', $relative_class );
	
	// Nama class selalu berada di elemen terakhir array
	$class_name = array_pop( $parts ); // "Xmlrpc_Blocker"
	
	// Sisa array adalah path direktorinya
	$dir_path = '';
	if ( ! empty( $parts ) ) {
		// Pastikan folder base (Includes/Admin) dikonversi ke huruf kecil agar sesuai dengan sistem file
		$parts[0] = strtolower( $parts[0] );
		// Gabungkan kembali menjadi path (Contoh: "includes/Services/")
		$dir_path = implode( '/', $parts ) . '/';
	}

	// Konversi Nama_Class menjadi format standar WP: class-nama-class.php
	$file_name = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';
	
	// Gabungkan semuanya menjadi path file absolut
	$file = $base_dir . $dir_path . $file_name;

	if ( file_exists( $file ) ) {
		require $file;
	}
});

/**
 * Bootstrapper: Inisialisasi Plugin.
 */
add_action( 'plugins_loaded', function() {
	load_plugin_textdomain( 'imhi-custom-login', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );

	if ( is_admin() ) {
		new Admin\Imhi_Login_Settings();
	}

	Includes\Imhi_Login_Handler::init();
});

/**
 * Hook Aktivasi Plugin.
 */
register_activation_hook( __FILE__, function() {
	$options = get_option( IMHI_LOGIN_OPTION, [] );
	$slug    = $options['custom_slug'] ?? '';

	if ( ! empty( $slug ) ) {
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?imhi_login_page=true', 'top' );
		flush_rewrite_rules();
	}
});

/**
 * Hook Deaktivasi Plugin.
 */
register_deactivation_hook( __FILE__, function() {
	flush_rewrite_rules();
});