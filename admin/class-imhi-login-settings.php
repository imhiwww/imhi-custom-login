<?php
/**
 * Menangani Halaman Pengaturan (Dashboard Admin) Plugin.
 * Bertanggung jawab untuk merender UI modern, memproses form, dan menyimpan opsi.
 *
 * @package Imhi\CustomLogin\Admin
 */

namespace Imhi\CustomLogin\Admin;

// Cegah akses langsung ke file ini demi keamanan.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Imhi_Login_Settings
 * Mengatur antarmuka pengguna di backend WordPress dan memproses penyimpanan data.
 */
class Imhi_Login_Settings {

	/**
	 * Constructor Class.
	 * Mendaftarkan semua hook yang dibutuhkan saat class dipanggil.
	 */
	public function __construct() {
		// Menambahkan menu ke dashboard admin
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		
		// Memuat file CSS dan JS khusus untuk halaman pengaturan kita
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
		
		// Menangani pemrosesan form saat disubmit (menggunakan Custom POST endpoint WP)
		add_action( 'admin_post_imhi_save_settings', [ $this, 'save_settings' ] );
	}

	/**
	 * Mendaftarkan halaman pengaturan ke menu "Pengaturan" (Settings) di WordPress.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_options_page(
			'Keamanan Login',                  // Judul Halaman (<title>)
			'Imhi Login',                      // Nama Menu di sidebar
			'manage_options',                  // Kapabilitas (Hanya admin yang bisa akses)
			'imhi-custom-login',               // Slug URL halaman
			[ $this, 'render_dashboard' ]      // Callback fungsi untuk merender HTML
		);
	}

	/**
	 * Memuat file aset (CSS & JS) hanya pada halaman pengaturan plugin ini.
	 * Ini memastikan performa admin WP tidak terbebani di halaman lain.
	 *
	 * @param string $hook Nama hook halaman admin saat ini.
	 * @return void
	 */
	public function enqueue_assets( string $hook ): void {
		// Hentikan jika ini bukan halaman pengaturan plugin kita
		if ( $hook !== 'settings_page_imhi-custom-login' ) {
			return;
		}

		// Memuat stylesheet modern kita
		wp_enqueue_style( 'imhi-admin-css', IMHI_LOGIN_URL . 'assets/css/imhi-admin.css', [], IMHI_LOGIN_VERSION );
		
		// Memuat script untuk logika Tab interaktif
		wp_enqueue_script( 'imhi-admin-js', IMHI_LOGIN_URL . 'assets/js/imhi-admin.js', [], IMHI_LOGIN_VERSION, true );
	}

	/**
	 * Menangani proses penyimpanan data saat form disubmit.
	 * Menggunakan metode admin-post.php agar lebih rapi daripada menggunakan template bawaan options.php.
	 *
	 * @return void
	 */
	public function save_settings(): void {
		// 1. Keamanan: Pastikan user memiliki hak akses
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Akses ditolak. Anda tidak memiliki izin untuk melakukan tindakan ini.' );
		}

		// 2. Keamanan: Verifikasi Nonce (mencegah serangan CSRF)
		check_admin_referer( 'imhi_save_action', 'imhi_nonce' );

		// 3. Ambil data mentah dari request POST
		$data = $_POST['imhi_options'] ?? [];
		
		// 4. Proses Sanitasi Ketat (Clean Data)
		$clean_data = [
			// Sanitasi slug: hanya huruf kecil, angka, dan strip
			'custom_slug'       => sanitize_title( $data['custom_slug'] ?? '' ),
			
			// Sanitasi checkbox: simpan sebagai integer 1 (aktif) atau 0 (nonaktif)
			'disable_xmlrpc'    => isset( $data['disable_xmlrpc'] ) ? 1 : 0,
			'enable_rate_limit' => isset( $data['enable_rate_limit'] ) ? 1 : 0,
			
			// Sanitasi angka: gunakan absint() untuk memastikan nilai absolut/positif, dan set batas minimum
			'max_retries'       => max( 1, absint( $data['max_retries'] ?? 5 ) ),
			'lockout_duration'  => max( 300, absint( $data['lockout_duration'] ?? 3600 ) ),
		];

		// 5. Simpan data bersih ke database WordPress
		update_option( IMHI_LOGIN_OPTION, $clean_data );

		// 6. WAJIB: Flush rewrite rules karena kita mungkin mengubah slug login
		flush_rewrite_rules();

		// 7. Redirect kembali ke halaman pengaturan dengan parameter sukses
		$redirect_url = add_query_arg( 
			[ 'page' => 'imhi-custom-login', 'updated' => 'true' ], 
			admin_url( 'options-general.php' ) 
		);
		
		wp_redirect( $redirect_url );
		exit;
	}

	/**
	 * Merender tampilan antarmuka (HTML) untuk halaman pengaturan.
	 * Menggunakan sistem Tab untuk memisahkan fitur.
	 *
	 * @return void
	 */
	public function render_dashboard(): void {
		// Ambil opsi yang tersimpan dari database
		$options = get_option( IMHI_LOGIN_OPTION, [] );
		$slug    = $options['custom_slug'] ?? '';
		?>
		<div class="wrap imhi-dashboard">
			
			<header class="imhi-header">
				<div class="imhi-brand">
					<h2>Imhiwww <span>Security</span></h2>
				</div>

				<div class="imhi-header-right">
					<div class="imhi-social-links">
						<a href="https://instagram.com/imhiwww" target="_blank" class="imhi-social-item" title="Instagram">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
						</a>
						<a href="https://facebook.com/imhiwww" target="_blank" class="imhi-social-item" title="Facebook">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
						</a>
						<a href="https://youtube.com/imhiwww" target="_blank" class="imhi-social-item" title="YouTube">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.42a2.78 2.78 0 0 0-1.94 2C1 8.11 1 12 1 12s0 3.89.46 5.58a2.78 2.78 0 0 0 1.94 2c1.72.42 8.6.42 8.6.42s6.88 0 8.6-.42a2.78 2.78 0 0 0 1.94-2C23 15.89 23 12 23 12s0-3.89-.46-5.58z"></path><polygon points="9.75 15.02 15.5 12 9.75 8.98 9.75 15.02"></polygon></svg>
						</a>
						<a href="https://github.com/imanhimawan" target="_blank" class="imhi-social-item" title="GitHub">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"></path></svg>
						</a>
					</div>
				</div>
			</header>

			<?php if ( isset( $_GET['updated'] ) ) : ?>
				<div class="imhi-notice success">
					<p>✨ <strong>Sukses!</strong> Pengaturan berhasil disimpan dan sistem *cache* telah disesuaikan.</p>
				</div>
			<?php endif; ?>

			<div class="imhi-dashboard-layout">
				
				<nav class="imhi-sidebar">
					<button class="imhi-tab-btn active" data-target="tab-general">General</button>
					<button class="imhi-tab-btn" data-target="tab-security">Security & Brute Force</button>
					<button class="imhi-tab-btn" data-target="tab-developer">Developer & Studio</button>
				</nav>

				<main class="imhi-content">
					<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="POST">
						
						<input type="hidden" name="action" value="imhi_save_settings">
						
						<?php wp_nonce_field( 'imhi_save_action', 'imhi_nonce' ); ?>

						<section id="tab-general" class="imhi-tab-panel active">
							<h3>URL Login Kustom</h3>
							<p class="text-muted">Amankan situs WordPress Anda dengan mengubah jalur akses <i>default</i>. Mengganti URL login adalah lapis pertahanan pertama yang paling efektif untuk mengecoh bot otomatis dan meminimalisir serangan <i>brute force</i> yang menargetkan halaman admin. Jika sewaktu-waktu Anda ingin menonaktifkan fitur ini dan mengembalikan jalur masuk ke pengaturan standar bawaan WordPress (<code>wp-login.php</code>), cukup kosongkan kolom input di bawah ini.</p>
							
							<div class="imhi-notice" style="background-color: #eff6ff; border-left: 4px solid var(--imhi-primary); padding: 12px 16px; border-radius: var(--imhi-radius-sm); margin-bottom: 20px;">
								<p style="margin: 0; font-size: 13px; color: #1e3a8a;">
									<strong>Perhatian Penting:</strong> Setiap kali Anda mengubah atau mengosongkan URL kustom di bawah, Anda <strong>wajib</strong> memperbarui struktur <i>routing</i> situs. Setelah menekan tombol "Simpan Konfigurasi" di halaman ini, silakan menuju menu <strong>Pengaturan > Permalink</strong> dan langsung klik tombol <strong>"Simpan Perubahan"</strong> (tanpa perlu mengubah opsi apapun di halaman tersebut).
								</p>
							</div>
							
							<div class="imhi-form-group">
								<label>URL Login Baru</label>
								<div class="imhi-input-group">
									<span class="imhi-prefix"><?php echo trailingslashit( home_url() ); ?></span>
									<input type="text" name="imhi_options[custom_slug]" value="<?php echo esc_attr( $slug ); ?>" placeholder="masuk-area-rahasia" class="imhi-input">
								</div>
								<p class="text-muted" style="margin-top: 8px;">Hanya gunakan huruf kecil, angka, dan setrip (-).</p>
							</div>
						</section>

						<section id="tab-security" class="imhi-tab-panel">
							<h3>Proteksi Berlapis</h3>
							
							<div class="imhi-toggle-row">
								<div>
									<h4>Matikan XML-RPC</h4>
									<p class="text-muted">Tutup celah pintas favorit *hacker* untuk melancarkan serangan *brute force*.</p>
								</div>
								<label class="imhi-switch">
									<input type="checkbox" name="imhi_options[disable_xmlrpc]" <?php checked( $options['disable_xmlrpc'] ?? 0, 1 ); ?>>
									<span class="imhi-slider"></span>
								</label>
							</div>

							<div class="imhi-toggle-row">
								<div>
									<h4>Limit Percobaan Login (Rate Limiter)</h4>
									<p class="text-muted">Blokir otomatis IP Address yang mencoba login gagal berulang kali.</p>
								</div>
								<label class="imhi-switch">
									<input type="checkbox" name="imhi_options[enable_rate_limit]" <?php checked( $options['enable_rate_limit'] ?? 0, 1 ); ?>>
									<span class="imhi-slider"></span>
								</label>
							</div>
							
							<div class="imhi-grid-2">
								<div class="imhi-form-group">
									<label>Batas Gagal Login</label>
									<input type="number" name="imhi_options[max_retries]" value="<?php echo esc_attr( $options['max_retries'] ?? 5 ); ?>" min="1" class="imhi-input">
									<p class="text-muted">Kali percobaan.</p>
								</div>
								<div class="imhi-form-group">
									<label>Durasi Blokir IP</label>
									<input type="number" name="imhi_options[lockout_duration]" value="<?php echo esc_attr( $options['lockout_duration'] ?? 3600 ); ?>" min="300" class="imhi-input">
									<p class="text-muted">Dalam hitungan detik (Default: 3600 = 1 jam).</p>
								</div>
							</div>
						</section>

						<section id="tab-developer" class="imhi-tab-panel">
							<div class="imhi-dev-profile">
								<div class="imhi-dev-header">
									<div class="imhi-dev-avatar">
										<span>IH</span>
									</div>
									<div class="imhi-dev-info">
										<h3>Iman Himawan</h3>
										<p>Senior WordPress Developer & Digital Strategist</p>
									</div>
								</div>

								<div class="imhi-dev-bio">
									<p>Halo! Saya adalah *freelance web developer* spesialis WordPress dengan pengalaman mendalam di industri digital. Melalui <strong>Imhiwww Studio</strong>, saya mendesain dan membangun solusi web yang tidak hanya cepat dan aman, tapi juga berorientasi kuat pada Konversi.</p>
								</div>

								<div class="imhi-brand-box">
									<h4>Tentang Imhiwww Studio</h4>
									<p><strong>Imhiwww Studio</strong> adalah personal agensi digital profesional yang berfokus pada penyediaan jasa pengembangan <i>website</i> performa tinggi, optimasi mesin pencari (SEO), dan manajemen kampanye Google Ads. Kami hadir untuk membantu bisnis Anda tumbuh, mendapatkan lebih banyak prospek, dan mendominasi pasar digital dengan strategi yang terukur serta berorientasi pada ROI (<i>Return on Investment</i>).</p>
									<div class="imhi-dev-actions">
										<a href="https://imhiwww.com/layanan" target="_blank" class="imhi-btn-outline">Lihat Layanan Kami</a>
										<a href="https://imhiwww.com/portoflio" target="_blank" class="imhi-btn-outline">Portfolio Proyek</a>
									</div>
								</div>

								<div class="imhi-dev-footer">
									<p>Butuh bantuan kustomisasi *website*, desain arsitektur plugin, atau kolaborasi proyek?<br> Jangan ragu untuk menghubungi saya di <strong>work@imhiwww.com</strong>.</p>
								</div>
							</div>
						</section>

						<div class="imhi-form-actions">
							<button type="submit" class="imhi-btn imhi-btn-primary">Simpan Konfigurasi</button>
						</div>

					</form>
				</main>
			</div>
		</div>
		<?php
	}
}