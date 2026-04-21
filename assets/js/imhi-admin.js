/**
 * Logika Interaktif UI Dashboard Admin - Imhi Custom Login.
 * Menggunakan arsitektur berbasis Class (OOP) dan Strict Mode untuk 
 * mencegah polusi scope global dan memastikan kompatibilitas tinggi.
 *
 * @package Imhi\CustomLogin
 * @author  Iman Himawan (Imhiwww Studio)
 */

document.addEventListener( 'DOMContentLoaded', () => {
    'use strict';

    /**
     * Class ImhiAdminDashboard
     * Menangani semua interaksi DOM di halaman pengaturan plugin.
     */
    class ImhiAdminDashboard {

        /**
         * Konstruktor Class.
         * Mengambil semua elemen DOM yang dibutuhkan ke dalam properti class.
         */
        constructor() {
            // Elemen Navigasi Tab
            this.tabs = document.querySelectorAll( '.imhi-tab-btn' );
            this.panels = document.querySelectorAll( '.imhi-tab-panel' );
            
            // Elemen Form & Input
            this.slugInput = document.querySelector( 'input[name="imhi_options[custom_slug]"]' );
            
            // Elemen Notifikasi
            this.noticeBox = document.querySelector( '.imhi-notice.success' );

            // Key untuk menyimpan tab aktif di browser session
            this.storageKey = 'imhi_active_tab_state';

            // Jalankan inisialisasi jika elemen tab ditemukan
            if ( this.tabs.length > 0 ) {
                this.init();
            }
        }

        /**
         * Fungsi Inisialisasi Utama.
         * Memanggil semua sub-rutin pengaturan UI.
         */
        init() {
            this.setupTabs();
            this.setupLiveSanitization();
            this.setupNoticeAutoDismiss();
        }

        /**
         * Mengatur sistem Navigasi Tab.
         * Termasuk logika untuk mengingat tab terakhir yang dibuka user 
         * menggunakan Session Storage browser.
         */
        setupTabs() {
            // 1. Cek apakah ada tab yang tersimpan di Session Storage (setelah reload/save)
            const savedTab = sessionStorage.getItem( this.storageKey );
            if ( savedTab ) {
                this.switchTab( savedTab );
            }

            // 2. Tambahkan event listener ke setiap tombol tab
            this.tabs.forEach( tab => {
                tab.addEventListener( 'click', ( e ) => {
                    e.preventDefault();
                    
                    // Ambil target ID dari atribut data-target (contoh: 'tab-security')
                    const targetId = tab.getAttribute( 'data-target' );
                    
                    // Pindah tab secara visual
                    this.switchTab( targetId );
                    
                    // Simpan state ke Session Storage
                    sessionStorage.setItem( this.storageKey, targetId );
                });
            });
        }

        /**
         * Fungsi pembantu untuk mengubah visibilitas Tab.
         * * @param {string} targetId ID dari panel tab yang ingin ditampilkan.
         */
        switchTab( targetId ) {
            // Hilangkan class 'active' dari semua tombol tab
            this.tabs.forEach( t => t.classList.remove( 'active' ) );
            
            // Sembunyikan semua panel konten
            this.panels.forEach( p => p.classList.remove( 'active' ) );

            // Cari tombol dan panel yang sesuai dengan ID target
            const activeTabBtn = document.querySelector( `.imhi-tab-btn[data-target="${targetId}"]` );
            const activePanel = document.getElementById( targetId );

            // Tambahkan class 'active' agar muncul di layar
            if ( activeTabBtn && activePanel ) {
                activeTabBtn.classList.add( 'active' );
                activePanel.classList.add( 'active' );
            }
        }

        /**
         * Mengatur Filter Input secara Live.
         * Meningkatkan UX dengan menolak karakter ilegal (spasi, simbol) 
         * langsung saat user mengetik di kolom "URL Login Baru".
         */
        setupLiveSanitization() {
            if ( ! this.slugInput ) return;

            this.slugInput.addEventListener( 'input', ( e ) => {
                let value = e.target.value;
                
                // Ubah ke huruf kecil
                value = value.toLowerCase();
                
                // Ganti spasi dengan setrip (-)
                value = value.replace( /\s+/g, '-' );
                
                // Hapus semua karakter selain huruf, angka, setrip, dan garis bawah
                value = value.replace( /[^a-z0-9\-_]/g, '' );
                
                // Kembalikan nilai yang sudah bersih ke input box
                e.target.value = value;
            });
        }

        /**
         * Mengatur Notifikasi Sukses agar hilang secara otomatis.
         * Mencegah dashboard terlihat penuh oleh pesan statis.
         */
        setupNoticeAutoDismiss() {
            if ( ! this.noticeBox ) return;

            // Tunggu 4 detik (4000ms), lalu mulai efek transisi memudar
            setTimeout( () => {
                this.noticeBox.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                this.noticeBox.style.opacity = '0';
                this.noticeBox.style.transform = 'translateY(-10px)';
                
                // Setelah efek pudar selesai (500ms), hapus elemen dari DOM sepenuhnya
                setTimeout( () => {
                    this.noticeBox.remove();
                }, 500 );

            }, 4000 );
        }
    }

    // Eksekusi Class Dashboard
    new ImhiAdminDashboard();

});