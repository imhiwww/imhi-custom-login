<?php
/**
 * Service: XML-RPC Blocker.
 * Menangani penonaktifan fitur XML-RPC secara menyeluruh untuk menutup 
 * celah serangan DDoS dan Brute Force (khususnya eksploitasi system.multicall).
 *
 * @package Imhi\CustomLogin\Includes\Services
 */

declare(strict_types=1);

namespace Imhi\CustomLogin\Includes\Services;

// Cegah akses langsung demi keamanan.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Xmlrpc_Blocker
 * Mengisolasi logika pemblokiran XML-RPC.
 * Ditandai sebagai 'final' agar kelas ini tidak dapat di-extend oleh pihak ketiga.
 */
final class Xmlrpc_Blocker {

	/**
	 * Konstruktor Class.
	 * Menerima injeksi array pengaturan plugin dari Main Handler.
	 *
	 * @param array $options Opsi konfigurasi dari database.
	 */
	public function __construct( public readonly array $options ) {
		// Cek apakah user mengaktifkan fitur blokir XML-RPC di pengaturan.
		// Jika tidak (0 atau kosong), hentikan eksekusi class ini.
		if ( empty( $this->options['disable_xmlrpc'] ) ) {
			return;
		}

		$this->init_hooks();
	}

	/**
	 * Mendaftarkan semua filter dan action untuk memblokir XML-RPC di berbagai level.
	 *
	 * @return void
	 */
	private function init_hooks(): void {
		// 1. Level Inti: Matikan fungsi utama XML-RPC bawaan WordPress
		add_filter( 'xmlrpc_enabled', '__return_false' );

		// 2. Level Header: Hapus header X-Pingback dari respons HTTP
		add_filter( 'wp_headers', [ $this, 'remove_x_pingback_header' ] );

		// 3. Level Eksekusi: Blokir akses langsung ke file xmlrpc.php lebih awal
		add_action( 'init', [ $this, 'block_direct_xmlrpc_requests' ], 0 );
	}

	/**
	 * [HOOK] Menghapus header 'X-Pingback'.
	 * Bot otomatis sering memindai header HTTP untuk mencari 'X-Pingback'.
	 * Jika dihapus, situs kita terlihat seperti tidak mendukung XML-RPC sejak awal.
	 *
	 * @param array $headers Array yang berisi daftar header HTTP WordPress.
	 * @return array Header HTTP yang sudah dibersihkan.
	 */
	public function remove_x_pingback_header( array $headers ): array {
		if ( isset( $headers['X-Pingback'] ) ) {
			unset( $headers['X-Pingback'] );
		}
		
		return $headers;
	}

	/**
	 * [HOOK] Memblokir eksekusi file xmlrpc.php secara paksa.
	 * Menghentikan bot yang mencoba mengakses endpoint XML-RPC secara langsung.
	 * Mengembalikan status 403 (Forbidden) tanpa perlu memuat seluruh template tema.
	 *
	 * @return void
	 */
	public function block_direct_xmlrpc_requests(): void {
		// WordPress mendefinisikan konstanta XMLRPC_REQUEST saat file xmlrpc.php diakses.
		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			
			// Kirim kode status HTTP 403 (Terlarang)
			status_header( 403 );
			nocache_headers();
			
			// Hentikan eksekusi script dan tampilkan pesan error yang rapi
			wp_die( 
				'<strong>Akses Ditolak</strong>: Fitur XML-RPC pada situs ini telah dinonaktifkan oleh Imhiwww Security demi alasan keamanan.', 
				'Akses Terlarang', 
				[ 'response' => 403 ] 
			);
		}
	}
}