<?php
/**
 * Service: Brute Force Protection (Rate Limiter).
 * Menangani logika pemblokiran IP untuk mencegah serangan tebak sandi (Brute Force).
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
 * Class Brute_Force
 * Diisolasi sebagai Service mandiri agar Main Handler tidak kelebihan beban (Fat Controller).
 * Ditandai sebagai 'final' agar tidak bisa di-extend, menjaga integritas keamanan.
 */
final class Brute_Force {

	/**
	 * Konstruktor Class.
	 * Menerima injeksi dependensi berupa pengaturan plugin.
	 * Menggunakan 'readonly property promotion' (Fitur PHP 8.1+) untuk kode yang lebih ringkas dan Immutable.
	 *
	 * @param array $options Konfigurasi plugin dari database.
	 */
	public function __construct( public readonly array $options ) {
		$this->init_hooks();
	}

	/**
	 * Mendaftarkan semua filter dan action yang diperlukan untuk proteksi login.
	 *
	 * @return void
	 */
	private function init_hooks(): void {
		// Prioritas 21 memastikan pengecekan kita berjalan setelah WP memvalidasi input dasar
		add_filter( 'authenticate', [ $this, 'check_ip_block_status' ], 21, 3 );
		
		// Hook saat login gagal
		add_action( 'wp_login_failed', [ $this, 'record_failed_login' ] );
		
		// Hook saat login berhasil
		add_action( 'wp_login', [ $this, 'clear_failed_login_records' ], 10, 2 );
		
		// Hook UI untuk memberikan feedback visual pada form login
		add_filter( 'shake_error_codes', [ $this, 'add_shake_animation_on_block' ] );
	}

	/**
	 * Mendapatkan alamat IP pengguna dengan aman.
	 * Mendukung arsitektur server modern termasuk Reverse Proxy dan CDN (seperti Cloudflare).
	 *
	 * @return string Alamat IP yang sudah divalidasi.
	 */
	private function get_client_ip(): string {
		$ip = '0.0.0.0';
		
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			// Dukungan prioritas untuk Cloudflare
			$ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
		} elseif ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			// IP dari shared internet
			$ip = $_SERVER['HTTP_CLIENT_IP'];
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			// Mengambil IP asli dari proxy (biasanya IP pertama dalam daftar koma)
			$ip = explode( ',', $_SERVER['HTTP_X_FORWARDED_FOR'] )[0];
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			// Fallback standar
			$ip = $_SERVER['REMOTE_ADDR'];
		}
		
		// Filter sanitasi ketat untuk memastikan format IP valid (IPv4/IPv6)
		return (string) filter_var( trim( wp_unslash( $ip ) ), FILTER_VALIDATE_IP );
	}

	/**
	 * [HOOK] Mencegat proses otentikasi.
	 * Mengecek apakah IP klien saat ini sedang berada dalam daftar hitam (Transient).
	 *
	 * @param \WP_User|\WP_Error|null $user     Objek user hasil otentikasi sebelumnya.
	 * @param string                  $username Username yang dikirimkan.
	 * @param string                  $password Password yang dikirimkan.
	 * @return \WP_User|\WP_Error|null Mengembalikan WP_Error jika IP terblokir.
	 */
	public function check_ip_block_status( $user, string $username, string $password ) {
		$ip = $this->get_client_ip();
		
		// Abaikan jika IP tidak valid
		if ( ! $ip || $ip === '0.0.0.0' ) {
			return $user;
		}

		// Menggunakan hash MD5 pada IP untuk keamanan key transient
		$is_blocked = get_transient( 'imhi_rl_block_' . md5( $ip ) );

		if ( $is_blocked ) {
			// Hentikan proses otentikasi dan lempar error
			return new \WP_Error(
				'imhi_login_blocked',
				'<strong>AKSES DIBLOKIR</strong>: Terdeteksi terlalu banyak percobaan login yang gagal dari jaringan Anda. Demi keamanan, akses dibekukan sementara.'
			);
		}
		
		return $user;
	}

	/**
	 * [HOOK] Mencatat aktivitas IP saat terjadi kegagalan login.
	 * Jika batas maksimal tercapai, IP akan dimasukkan ke "penjara" (Transient Block).
	 *
	 * @param string $username Username yang gagal login (tidak digunakan secara langsung di sini, tapi di-pass oleh WP).
	 * @return void
	 */
	public function record_failed_login( string $username ): void {
		$ip = $this->get_client_ip();
		
		if ( ! $ip || $ip === '0.0.0.0' ) {
			return;
		}

		$ip_hash        = md5( $ip );
		$transient_name = 'imhi_rl_count_' . $ip_hash;
		
		// Ambil jumlah kegagalan saat ini dari cache
		$failures = (int) get_transient( $transient_name );
		$failures++;

		// Ambil konfigurasi batas limit (fallback aman jika kosong)
		$max_retries      = max( 1, absint( $this->options['max_retries'] ?? 5 ) );
		$lockout_duration = max( 300, absint( $this->options['lockout_duration'] ?? 3600 ) );
		
		// Durasi sistem mengingat percobaan gagal berturut-turut (10 Menit)
		$retries_duration = 600; 

		if ( $failures >= $max_retries ) {
			// Batas tercapai: Eksekusi pemblokiran dengan menyimpan transient blokir
			set_transient( 'imhi_rl_block_' . $ip_hash, true, $lockout_duration );
			
			// Bersihkan counter kegagalan karena IP sudah diblokir
			delete_transient( $transient_name );
		} else {
			// Belum mencapai batas: Perbarui counter kegagalan
			set_transient( $transient_name, $failures, $retries_duration );
		}
	}

	/**
	 * [HOOK] Menghapus catatan kegagalan jika pengguna akhirnya berhasil login.
	 * Mencegah pemblokiran yang tidak disengaja pada pengguna sah (False Positive).
	 *
	 * @param string   $user_login Username yang berhasil login.
	 * @param \WP_User $user       Objek user.
	 * @return void
	 */
	public function clear_failed_login_records( string $user_login, \WP_User $user ): void {
		$ip = $this->get_client_ip();
		
		if ( $ip && $ip !== '0.0.0.0' ) {
			delete_transient( 'imhi_rl_count_' . md5( $ip ) );
		}
	}

	/**
	 * [HOOK] Menambahkan kode error kita ke daftar animasi "shake" bawaan WP.
	 * Memberikan UX yang interaktif saat form login ditolak.
	 *
	 * @param array $codes Array daftar error code.
	 * @return array
	 */
	public function add_shake_animation_on_block( array $codes ): array {
		$codes[] = 'imhi_login_blocked';
		return $codes;
	}
}