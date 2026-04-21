<?php
/**
 * Service: URL Rewriter & Routing Interceptor.
 * Menangani pembuatan URL kustom, mencegat request ke halaman login,
 * serta memblokir akses ke path default WordPress (wp-admin & wp-login.php).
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
 * Class Url_Rewriter
 * Menangani semua manipulasi URL secara terpusat.
 * Ditandai sebagai 'final' untuk mencegah modifikasi arsitektur via class inheritance.
 */
final class Url_Rewriter {

	/**
	 * Konstruktor Class.
	 * Menerima injeksi slug kustom dari opsi yang tersimpan.
	 *
	 * @param string $slug Slug URL kustom yang aktif.
	 */
	public function __construct( public readonly string $slug ) {
		// Jika slug kosong, fitur ini dianggap nonaktif, hentikan inisialisasi hook.
		if ( empty( $this->slug ) ) {
			return;
		}

		$this->init_hooks();
	}

	/**
	 * Mendaftarkan semua filter dan action (Hooks) untuk memanipulasi routing URL.
	 *
	 * @return void
	 */
	private function init_hooks(): void {
		// 1. Setup URL Rewriting & Custom Query
		add_action( 'init', [ $this, 'register_rewrite_rules' ] );
		add_filter( 'query_vars', [ $this, 'register_query_vars' ] );
		
		// 2. Intersepsi Request Inti
		add_action( 'parse_request', [ $this, 'intercept_custom_login' ] );

		// 3. Proteksi Pintu Default WordPress
		add_action( 'login_init', [ $this, 'block_default_login_access' ], 1 );
		add_action( 'init', [ $this, 'block_default_admin_access' ], 1 );

		// 4. Modifikasi Link Internal & Redirect
		add_filter( 'site_url', [ $this, 'filter_internal_site_url' ], 10, 4 );
		add_filter( 'wp_redirect', [ $this, 'filter_logout_redirect' ], 10, 2 );
	}

	/**
	 * Mendaftarkan aturan penulisan ulang URL (Rewrite Rule).
	 * Memberitahu WordPress bahwa URL kustom kita valid dan mengarah ke parameter internal.
	 *
	 * @return void
	 */
	public function register_rewrite_rules(): void {
		add_rewrite_rule( '^' . $this->slug . '/?$', 'index.php?imhi_login_page=true', 'top' );
	}

	/**
	 * Mendaftarkan variable kustom ke dalam sistem query WordPress.
	 *
	 * @param array $vars Array dari query variables yang sudah ada.
	 * @return array
	 */
	public function register_query_vars( array $vars ): array {
		$vars[] = 'imhi_login_page';
		return $vars;
	}

	/**
	 * [HOOK] Mencegat request ketika URL kustom diakses.
	 * Secara dinamis memuat file wp-login.php di balik layar tanpa mengubah URL di browser.
	 * Termasuk optimasi Anti-Cache untuk memastikan form login selalu fresh.
	 *
	 * @param \WP $wp Objek WordPress environment saat ini.
	 * @return void
	 */
	public function intercept_custom_login( \WP $wp ): void {
		if ( isset( $wp->query_vars['imhi_login_page'] ) ) {
			
			// Bypass plugin cache (WP Rocket, W3 Total Cache, dll)
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			
			// Cegah cache di level server dan proxy
			nocache_headers();
			header( 'X-LiteSpeed-Cache-Control: no-cache' );

			// Deklarasikan variabel global yang wajib ada sebelum wp-login.php di-require
			global $error, $user_login;

			// Muat form otentikasi
			@require_once ABSPATH . 'wp-login.php';
			
			// Hentikan eksekusi WP agar tidak memuat template tema front-end
			exit;
		}
	}

	/**
	 * [HOOK] Memblokir akses langsung ke file wp-login.php.
	 * Mengarahkan bot atau peretas yang mencari path default ke halaman 404.
	 *
	 * @return void
	 */
	public function block_default_login_access(): void {
		$request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$request_path = trim( (string) parse_url( $request_uri, PHP_URL_PATH ), '/' );

		// Jika path saat ini bukan slug kustom kita, berarti mereka mengakses via wp-login.php langsung
		if ( $request_path !== $this->slug ) {
			$this->trigger_404();
		}
	}

	/**
	 * [HOOK] Memblokir akses ke direktori /wp-admin/ bagi pengguna yang tidak terauntentikasi.
	 * Mengecualikan request AJAX dan Cronjob agar fitur website tetap berjalan normal.
	 *
	 * @return void
	 */
	public function block_default_admin_access(): void {
		if ( ! is_user_logged_in() && ! wp_doing_ajax() && ! wp_doing_cron() ) {
			$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
			
			if ( str_contains( $request_uri, '/wp-admin' ) ) {
				$this->trigger_404();
			}
		}
	}

	/**
	 * [HOOK] Memanipulasi fungsi site_url() di internal WordPress.
	 * Memastikan bahwa link seperti "Lupa Password" atau email notifikasi mengarah ke slug kustom.
	 *
	 * @param string      $url     URL hasil render asli.
	 * @param string      $path    Path relatif yang diminta.
	 * @param string|null $scheme  Skema (http/https).
	 * @param int|null    $blog_id ID Blog (untuk multisite).
	 * @return string URL yang sudah dimodifikasi.
	 */
	public function filter_internal_site_url( string $url, string $path, ?string $scheme, ?int $blog_id ): string {
		if ( str_contains( $url, 'wp-login.php' ) ) {
			// Pertahankan query string yang ada (misal: ?action=rp atau ?checkemail=confirm)
			$query_string = str_contains( $url, '?' ) ? '?' . explode( '?', $url, 2 )[1] : '';
			return home_url( $this->slug . '/' . $query_string, $scheme );
		}
		return $url;
	}

	/**
	 * [HOOK] Memastikan proses redirect setelah logout tetap berada di URL kustom.
	 *
	 * @param string $location URL tujuan redirect.
	 * @param int    $status   Status code HTTP (biasanya 302).
	 * @return string
	 */
	public function filter_logout_redirect( string $location, int $status ): string {
		if ( str_contains( $location, 'wp-login.php?loggedout=true' ) ) {
			return home_url( $this->slug . '/?loggedout=true', 'https' );
		}
		return $location;
	}

	/**
	 * Helper Method: Memicu respon 404 (Not Found) secara paksa.
	 * Digunakan untuk menyamarkan ketiadaan form login default.
	 * Menggunakan return type 'never' karena script dihentikan di dalam metode ini.
	 *
	 * @return never
	 */
	private function trigger_404(): never {
		global $wp_query;
		
		// Ubah status query utama menjadi 404
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
		
		// Muat template 404 dari tema yang aktif
		get_template_part( '404' );
		
		exit;
	}
}