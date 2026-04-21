<?php
/**
 * Main Orchestrator untuk Imhi Custom Login.
 * * Kelas ini bertanggung jawab untuk memuat konfigurasi dan menginisialisasi 
 * berbagai layanan keamanan (Services) berdasarkan pengaturan user.
 *
 * @package           Imhi\CustomLogin\Includes
 * @author            Iman Himawan (Imhiwww Studio)
 * @license           GPL v2 or later
 */

declare(strict_types=1);

namespace Imhi\CustomLogin\Includes;

// Keamanan: Cegah akses langsung.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Imhi_Login_Handler
 * * Menggunakan pola Singleton untuk memastikan hanya ada satu instance handler 
 * yang berjalan selama siklus hidup request WordPress.
 */
final class Imhi_Login_Handler {

	/**
	 * Menyimpan instance tunggal dari kelas ini.
	 * * @var Imhi_Login_Handler|null
	 */
	private static ?self $instance = null;

	/**
	 * Menyimpan seluruh pengaturan plugin dari database.
	 * 'readonly' memastikan data ini tidak dimodifikasi secara tidak sengaja.
	 * * @var array
	 */
	public readonly array $options;

	/**
	 * Menyimpan slug login kustom yang telah ditentukan user.
	 * * @var string
	 */
	public readonly string $slug;

	/**
	 * Constructor (Private).
	 * Mengambil opsi dari database dan memicu inisialisasi layanan.
	 */
	private function __construct() {
		// Mengambil data dari tabel wp_options.
		$this->options = get_option( IMHI_LOGIN_OPTION, [] );
		
		// Normalisasi slug: pastikan tidak null.
		$this->slug = (string) ( $this->options['custom_slug'] ?? '' );

		$this->initialize_services();
	}

	/**
	 * Inisialisasi Singleton.
	 * * @return self
	 */
	public static function init(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Inisialisasi Layanan (Services).
	 * * Bagian ini mendistribusikan logika ke modul-modul spesifik (SOLID Principles).
	 * Handler hanya bertugas memanggil, bukan mengeksekusi logika di dalamnya.
	 * * @return void
	 */
	private function initialize_services(): void {

		// 1. Inisialisasi Service Auto-Updater
		new Services\Plugin_Updater();
		
		/**
		 * 2. Layanan Pemblokir XML-RPC.
		 * Selalu dipanggil karena pengecekan status (aktif/nonaktif) 
		 * sudah ditangani secara internal di dalam class Xmlrpc_Blocker.
		 */
		new Services\Xmlrpc_Blocker( $this->options );

		/**
		 * 3. Layanan URL Rewriter & Routing.
		 * Hanya dipanggil jika user sudah mengisi slug kustom. 
		 * Jika kosong, WordPress akan menggunakan login standar secara otomatis.
		 */
		if ( ! empty( $this->slug ) ) {
			new Services\Url_Rewriter( $this->slug );
		}

		/**
		 * 4. Layanan Proteksi Brute Force (Rate Limiter).
		 * Hanya diaktifkan jika fitur "Enable Rate Limit" dicentang di dashboard admin.
		 */
		if ( ! empty( $this->options['enable_rate_limit'] ) ) {
			new Services\Brute_Force( $this->options );
		}
	}
}