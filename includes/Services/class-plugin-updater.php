<?php
/**
 * Service: GitHub Plugin Updater.
 * Terintegrasi dengan GitHub API untuk mengambil versi terbaru dari halaman Releases.
 *
 * @package Imhi\CustomLogin\Includes\Services
 */

declare(strict_types=1);

namespace Imhi\CustomLogin\Includes\Services;

// Cegah akses langsung.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin_Updater {

	/**
	 * Konfigurasi Repositori GitHub Kamu.
	 * PASTIKAN REPOSITORY INI BERSIFAT PUBLIC.
	 */
	private string $github_user = 'imanhimawan'; // Username GitHub kamu
	private string $github_repo = 'imhi-custom-login'; // Nama repository kamu

	private string $plugin_slug;
	private string $slug_name = 'imhi-custom-login';

	public function __construct() {
		$this->plugin_slug = plugin_basename( IMHI_LOGIN_PATH . 'imhi-custom-login.php' );
		$this->init_hooks();
	}

	private function init_hooks(): void {
		add_filter( 'site_transient_update_plugins', [ $this, 'check_for_update' ] );
		add_filter( 'plugins_api', [ $this, 'plugin_info_popup' ], 20, 3 );
		add_action( 'upgrader_process_complete', [ $this, 'purge_update_cache' ], 10, 2 );
		
		// Hook sangat penting: Memperbaiki nama folder saat WP mengekstrak ZIP dari GitHub
		add_filter( 'upgrader_source_selection', [ $this, 'rename_github_folder' ], 10, 3 );
	}

	/**
	 * Mengambil data rilis terbaru dari GitHub API.
	 */
	private function get_github_release(): ?\stdClass {
		$cache_key = 'imhi_github_updater_cache';
		$cache = get_transient( $cache_key );

		if ( $cache !== false ) {
			return $cache;
		}

		$api_url = "https://api.github.com/repos/{$this->github_user}/{$this->github_repo}/releases/latest";

		// GitHub API mewajibkan adanya User-Agent
		$response = wp_remote_get( $api_url, [
			'timeout' => 10,
			'headers' => [
				'Accept'     => 'application/vnd.github.v3+json',
				'User-Agent' => 'Imhiwww-WordPress-Updater'
			]
		]);

		if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
			return null;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ) );

		if ( ! $data || ! isset( $data->tag_name ) ) {
			return null;
		}

		// Simpan cache selama 3 jam untuk menghindari limit API GitHub
		set_transient( $cache_key, $data, 3 * HOUR_IN_SECONDS );

		return $data;
	}

	/**
	 * Mengecek apakah ada versi baru di GitHub.
	 */
	public function check_for_update( $transient ) {
		if ( empty( $transient->checked ) ) {
			return $transient;
		}

		$release = $this->get_github_release();
		if ( ! $release ) {
			return $transient;
		}

		// Bersihkan tag (misal "v2.1.0" menjadi "2.1.0")
		$latest_version = ltrim( $release->tag_name, 'v' );

		if ( version_compare( IMHI_LOGIN_VERSION, $latest_version, '<' ) ) {
			$update = new \stdClass();
			$update->slug        = $this->slug_name;
			$update->plugin      = $this->plugin_slug;
			$update->new_version = $latest_version;
			$update->url         = $release->html_url; // Link ke halaman rilis GitHub
			
			// Menggunakan zipball default dari GitHub
			$update->package     = $release->zipball_url; 

			$transient->response[ $this->plugin_slug ] = $update;
		}

		return $transient;
	}

	/**
	 * Menampilkan pop-up detail versi dari GitHub Changelog.
	 */
	public function plugin_info_popup( $false, string $action, \stdClass $args ) {
		if ( $action !== 'plugin_information' || $args->slug !== $this->slug_name ) {
			return $false;
		}

		$release = $this->get_github_release();
		if ( ! $release ) {
			return $false;
		}

		$latest_version = ltrim( $release->tag_name, 'v' );

		// Parse Markdown sederhana dari GitHub Body ke HTML
		$changelog = nl2br( esc_html( $release->body ) );

		$info = new \stdClass();
		$info->name          = 'Imhi Custom Login';
		$info->slug          = $this->slug_name;
		$info->version       = $latest_version;
		$info->author        = 'Iman Himawan (Imhiwww Studio)';
		$info->author_profile= 'https://imhiwww.com';
		$info->download_link = $release->zipball_url;
		$info->sections      = [
			'description' => '<p>Pembaruan terbaru ditarik langsung dari server repositori resmi Imhiwww Studio.</p>',
			'changelog'   => $changelog,
		];

		return $info;
	}

	/**
	 * [PENTING] Memperbaiki nama folder ZIP bawaan GitHub.
	 * Mengubah nama folder acak (imhi-custom-login-1a2b3c) menjadi standar (imhi-custom-login).
	 */
	public function rename_github_folder( string $source, string $remote_source, \WP_Upgrader $upgrader ): string {
		global $wp_filesystem;

		// Cek apakah ini folder dari repositori kita
		if ( str_contains( $source, $this->github_repo ) ) {
			$new_source = trailingslashit( $remote_source ) . $this->slug_name;
			
			// Ubah nama folder menggunakan sistem file WP
			$wp_filesystem->move( $source, $new_source, true );
			
			return trailingslashit( $new_source );
		}

		return $source;
	}

	/**
	 * Hapus cache ketika update selesai.
	 */
	public function purge_update_cache( $upgrader_object, array $options ): void {
		if ( $options['action'] === 'update' && $options['type'] === 'plugin' ) {
			delete_transient( 'imhi_github_updater_cache' );
		}
	}
}