<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | Here you can change the default title of your admin panel.
    |
    | For detailed instructions you can look the title section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'AdminLTE 3',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Here you can activate the favicon.
    |
    | For detailed instructions you can look the favicon section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => false,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | Here you can allow or not the use of external google fonts. Disabling the
    | google fonts may be useful if your admin panel internet access is
    | restricted somehow.
    |
    | For detailed instructions you can look the google fonts section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    |
    | Here you can change the logo of your admin panel.
    |
    | For detailed instructions you can look the logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<b>Admin</b>LTE',
    'logo_img' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
    'logo_img_class' => 'brand-image img-circle elevation-3',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => 'Admin Logo',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    |
    | Here you can setup an alternative logo to use on your login and register
    | screens. When disabled, the admin panel logo will be used instead.
    |
    | For detailed instructions you can look the auth logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => false,
        'img' => [
            'path' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
            'alt' => 'Auth Logo',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    |
    | Here you can change the preloader animation configuration. Currently, two
    | modes are supported: 'fullscreen' for a fullscreen preloader animation
    | and 'cwrapper' to attach the preloader animation into the content-wrapper
    | element and avoid overlapping it with the sidebars and the top navbar.
    |
    | For detailed instructions you can look the preloader section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'preloader' => [
        'enabled' => false,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
            'alt' => 'AdminLTE Preloader Image',
            'effect' => 'animation__shake',
            'width' => 60,
            'height' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    |
    | Here you can activate and change the user menu.
    |
    | For detailed instructions you can look the user menu section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => null,
    'layout_fixed_navbar' => null,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-primary elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => 'home',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => false,
    'disable_darkmode_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Asset Bundling
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Asset Bundling option for the admin panel.
    | Currently, the next modes are supported: 'mix', 'vite' and 'vite_js_only'.
    | When using 'vite_js_only', it's expected that your CSS is imported using
    | JavaScript. Typically, in your application's 'resources/js/app.js' file.
    | If you are not using any of these, leave it as 'false'.
    |
    | For detailed instructions you can look the asset bundling section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'css/app.css',
    'laravel_js_path' => 'js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [

        // Menu untuk Panitia
        [
            'text' => 'Dashboard',
            'url'  => 'dashboard',
            'icon' => 'fas fa-home',
            'can'  => 'panitia',
        ],
        [
            'text' => 'Pembekalan',
            'icon' => 'fas fa-chalkboard-teacher',
            'can'  => 'menu_pembekalan_panitia',
            'submenu' => [
                ['text' => 'Data Materi', 'url' => 'pembekalan/materi', 'icon' => 'fas fa-book-open'],
                ['text' => 'Data Tugas', 'url' => 'pembekalan/tugas', 'icon' => 'fas fa-tasks'],
                ['text' => 'Jawaban Siswa', 'url' => 'pembekalan/jawaban-siswa', 'icon' => 'fas fa-clipboard-list'],
                ['text' => 'Absensi', 'url' => 'pembekalan/absensi/riwayat', 'icon' => 'fas fa-user-check'],
                ['text' => 'Cek Kelengkapan', 'url' => 'pembekalan/kelengkapan-siswa', 'icon' => 'fas fa-user-tag'],
                ['text' => 'Sikap', 'url' => 'pembekalan/sikap/riwayat', 'icon' => 'fas fa-notes-medical'],
                ['text' => 'Pembinaan', 'url' => 'pembekalan/pembinaan', 'icon' => 'fas fa-user-shield'],
                ['text' => 'Laporan', 'url' => 'pembekalan/laporan', 'icon' => 'fas fa-file-alt'],
            ],
        ],
        [
            'text' => 'PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'menu_pkl_panitia',
            'submenu' => [
                ['text' => 'Resume Bulanan', 'url' => 'pkl/resume', 'icon' => 'fas fa-file-alt'],
                ['text' => 'Absensi Jurnal', 'url' => 'pkl/upload-absensi-jurnal', 'icon' => 'fas fa-upload'],
                ['text' => 'Absen Selfie', 'url' => 'absensi-selfie', 'icon' => 'fas fa-camera'],
            ],
        ],
       
        [
            'text' => 'Sidang PKL',
            'icon' => 'fas fa-gavel',
            'can'  => 'menu_sidang_panitia',
            'submenu' => [
                ['text' => 'Ruangan', 'url' => 'sidang/ruangan', 'icon' => 'fas fa-door-open'],
                ['text' => 'Kriteria Sidang', 'url' => 'sidang/kriteria', 'icon' => 'fas fa-list-ol'],
                 ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
                 ['text' => 'Siswa Siap Dijadwalkan', 'url' => 'sidang/siap-generate', 'icon' => 'fas fa-user-check'],
                 ['text' => 'Penilaian', 'url' => 'sidang/penilaian', 'icon' => 'fas fa-certificate'],
                 ['text' => 'Monitoring Laporan', 'url' => 'sidang/laporan/admin', 'icon' => 'fas fa-file-alt'],
                 [
                     'text' => 'Dokumen Sidang',
                     'icon' => 'fas fa-folder-open',
                     'submenu' => [
                         ['text' => 'Berita Acara', 'url' => 'sidang/jadwal/dokumen/berita-acara/form', 'icon' => 'fas fa-file-signature'],
                         ['text' => 'Daftar Peserta', 'url' => 'sidang/jadwal/dokumen/hadir-siswa/form', 'icon' => 'fas fa-users'],
                         ['text' => 'Daftar Penguji', 'url' => 'sidang/jadwal/dokumen/hadir-penguji/form', 'icon' => 'fas fa-user-tie'],
                     ],
                 ],
            ],
        ],
        [
            'text' => 'Bimbingan PKL',
            'icon' => 'fas fa-comments',
            'can' => 'panitia',
            'submenu' => [
                ['text' => 'Monitoring Jadwal', 'url' => 'bimbingan', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Riwayat Bimbingan', 'url' => 'bimbingan/riwayat', 'icon' => 'fas fa-history'],
                [
                    'text' => 'Dokumen Bimbingan',
                    'icon' => 'fas fa-folder-open',
                    'submenu' => [
                        ['text' => 'Berita Acara', 'url' => 'bimbingan/dokumen/berita-acara/form', 'icon' => 'fas fa-file-signature'],
                        ['text' => 'Daftar Peserta', 'url' => 'bimbingan/dokumen/hadir-siswa/form', 'icon' => 'fas fa-users'],
                        ['text' => 'Daftar Pembimbing', 'url' => 'bimbingan/dokumen/hadir-pembimbing/form', 'icon' => 'fas fa-user-tie'],
                    ],
                ],
            ],
        ],
        [
            'text' => 'Penilaian Jurnal',
            'url' => 'jurnal',
            'icon' => 'fas fa-book-reader',
            'can' => 'panitia',
        ],
        ['text' => 'Master Aspek Jurnal', 'url' => 'jurnal/aspek', 'icon' => 'fas fa-list-check', 'can' => 'panitia'],
        ['text' => 'Izin Input Jurnal', 'url' => 'jurnal/izin-guru', 'icon' => 'fas fa-user-check', 'can' => 'panitia'],
        [
            'text' => 'Nilai Akhir PKL',
            'url' => 'penilaian-akhir',
            'icon' => 'fas fa-award',
            'can' => 'panitia',
        ],
        [
            'text' => 'Manajemen',
            'icon' => 'fas fa-cogs',
            'can'  => 'panitia',
            'submenu' => [
                ['text' => 'Sekolah', 'url' => 'sekolah', 'icon' => 'fas fa-school'],
                ['text' => 'Siswa', 'url' => 'siswa', 'icon' => 'fas fa-user-graduate'],
                ['text' => 'Kelas', 'url' => 'kelas', 'icon' => 'fas fa-chalkboard-teacher'],
                ['text' => 'Jurusan', 'url' => 'jurusan', 'icon' => 'fas fa-graduation-cap'],
                ['text' => 'Pembimbing', 'url' => 'pembimbing', 'icon' => 'fas fa-users'],
                ['text' => 'Pembimbing Perusahaan', 'url' => 'pembimbing-perusahaan', 'icon' => 'fas fa-building'],
                ['text' => 'Kelompok Bimbingan', 'url' => 'kelompok-bimbingan', 'icon' => 'fas fa-layer-group'],
                ['text' => 'Perusahaan', 'url' => 'perusahaan', 'icon' => 'fas fa-building'],
                ['text' => 'Rekap Wilayah', 'url' => 'perusahaan/rekap-wilayah', 'icon' => 'fas fa-map-marked-alt'],
                ['text' => 'User', 'url' => 'manajemen-user', 'icon' => 'fas fa-users-cog'],
                ['text' => 'Role', 'url' => 'manajemen-role', 'icon' => 'fas fa-user-tag'],
                ['text' => 'Komunikasi', 'url' => 'template-informasi', 'icon' => 'fas fa-envelope'],
                ['text' => 'Pengaturan', 'url' => 'setting/system', 'icon' => 'fas fa-tools'],
            ],
        ],
        [
            'text' => 'Administrasi',
            'icon' => 'fas fa-folder-open',
            'can'  => 'panitia',
            'submenu' => [
                ['text' => 'Sertifikat', 'url' => 'sertifikat/admin', 'icon' => 'fas fa-certificate'],
                ['text' => 'Surat Izin', 'url' => 'surat-izin-ortu', 'icon' => 'fas fa-file-alt'],
                ['text' => 'Tempat PKL', 'url' => 'tempat-pkl', 'icon' => 'fas fa-briefcase'],
                ['text' => 'Monitoring PKL', 'url' => 'monitoring', 'icon' => 'fas fa-eye'],
                ['text' => 'Checklist Dokumen', 'url' => 'monitoring/pengembalian-dokumen', 'icon' => 'fas fa-clipboard-check'],
            ],
        ],
        // Menu untuk Kepala Program
        [
            'text' => 'Dashboard',
            'url'  => 'dashboard',
            'icon' => 'fas fa-home',
            'can'  => 'kepala_program',
        ],
        [
            'text' => 'Surat Izin',
            'url'  => 'surat-izin-ortu',
            'icon' => 'fas fa-file-alt',
            'can'  => 'kepala_program',
        ],
        [
            'text' => 'Perusahaan',
            'url'  => 'perusahaan',
            'icon' => 'fas fa-building',
            'can'  => 'kepala_program',

        ],
        [
            'text' => 'Rekap Wilayah',
            'url'  => 'perusahaan/rekap-wilayah',
            'icon' => 'fas fa-map-marked-alt',
            'can'  => 'kepala_program',

        ],
        [
            'text' => 'Tempat PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'kepala_program',
            'submenu' => [
                [
                    'text' => 'Data Tempat',
                    'url'  => 'tempat-pkl',
                    'icon' => 'fas fa-tasks',
                ],
                [
                    'text' => 'Cetak Tempat',
                    'url'  => 'tempat-pkl/cetak',
                    'icon' => 'fas fa-print',
                ],

            ],
        ],

        [
            'text' => 'Monitoring',
            'icon' => 'fas fa-eye',
            'can'  => 'kepala_program',
            'submenu' => [
                [
                    'text' => 'Data Monitoring',
                    'url'  => 'monitoring',
                    'icon' => 'fas fa-tasks',
                ],
                [
                    'text' => 'Cetak Monitoring',
                    'url'  => 'monitoring/cetak',
                    'icon' => 'fas fa-print',
                ],

            ],
        ],

        [
            'text' => 'Pembekalan',
            'icon' => 'fas fa-chalkboard-teacher',
            'can'  => 'menu_pembekalan_kepala_program',
            'submenu' => [
                [
                    'text' => 'Data Materi',
                    'url'  => 'pembekalan/materi',
                    'icon' => 'fas fa-book-open',
                ],
                [
                    'text' => 'Data Tugas',
                    'url'  => 'pembekalan/tugas',
                    'icon' => 'fas fa-tasks',
                ],
                [
                    'text' => 'Jawaban Siswa',
                    'url'  => 'pembekalan/jawaban-siswa',
                    'icon' => 'fas fa-clipboard-list',
                ],
                [
                    'text' => 'Input Absensi',
                    'url'  => 'pembekalan/absensi/input',
                    'icon' => 'fas fa-user-check',
                ],
                [
                    'text' => 'Lihat Absensi',
                    'url'  => 'pembekalan/absensi/riwayat',
                    'icon' => 'fas fa-user-check',
                ],
                [
                    'text' => 'Master Kelengkapan',
                    'url'  => 'pembekalan/kelengkapan-master',
                    'icon' => 'fas fa-list-check',
                    'can'  => 'panitia',
                ],
                [
                    'text' => 'Cek Kelengkapan',
                    'url'  => 'pembekalan/kelengkapan-siswa',
                    'icon' => 'fas fa-user-tag',
                ],
                [
                    'text' => 'Input Sikap',
                    'url'  => 'pembekalan/sikap/input',
                    'icon' => 'fas fa-notes-medical',
                ],
                [
                    'text' => 'Lihat Sikap',
                    'url'  => 'pembekalan/sikap/riwayat',
                    'icon' => 'fas fa-notes-medical',
                ],
                [
                    'text' => 'Pembinaan',
                    'url'  => 'pembekalan/pembinaan',
                    'icon' => 'fas fa-user-shield',
                ],
                [
                    'text' => 'Laporan',
                    'url'  => 'pembekalan/laporan',
                    'icon' => 'fas fa-file-alt',
                ],
            ],
        ],

        [
            'text' => 'Dashboard',
            'url'  => 'dashboard',
            'icon' => 'fas fa-home',
            'can'  => 'siswa',
        ],
        [
            'text' => 'Pembekalan PKL',
            'icon' => 'fas fa-chalkboard-teacher',
            'can'  => 'menu_pembekalan_siswa',
            'submenu' => [
                [
                    'text' => 'Absensi',
                    'url'  => 'dashboard/siswa/absensi',
                    'icon' => 'fas fa-user-check',
                ],
                [
                    'text' => 'Materi',
                    'url'  => 'dashboard/siswa/materi',
                    'icon' => 'fas fa-book-open',
                ],
                [
                    'text' => 'Kerjakan Tugas',
                    'url'  => 'dashboard/siswa/tugas',
                    'icon' => 'fas fa-tasks',
                ],
                [
                    'text' => 'Nilai Tugas',
                    'url'  => 'dashboard/siswa/nilai',
                    'icon' => 'fas fa-star',
                ],
                [
                    'text' => 'Catatan Sikap',
                    'url'  => 'dashboard/siswa/sikap',
                    'icon' => 'fas fa-notes-medical',
                ],
                [
                    'text' => 'Sertifikat Pembekalan',
                    'url'  => 'dashboard/siswa/cetak-sertifikat',
                    'icon' => 'fas fa-certificate',
                ],
            ],
        ],
        [
            'text' => 'PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'menu_pkl_siswa',
            'submenu' => [
                ['text' => 'Absen Selfie', 'url' => 'absensi-selfie', 'icon' => 'fas fa-camera'],
                ['text' => 'Upload Jurnal', 'url' => 'pkl/upload-absensi-jurnal', 'icon' => 'fas fa-upload'],
                ['text' => 'Input Resume', 'url' => 'pkl/input-resume', 'icon' => 'fas fa-file-alt'],
                [
                    'text' => 'Data Pelaksanaan',
                    'url'  => 'sertifikat/pelaksanaan/form',
                    'icon' => 'fas fa-user-tie',
                ],
                [
                    'text' => 'Sertifikat PKL',
                    'url'  => 'sertifikat/pelaksanaan/cetak',
                    'icon' => 'fas fa-certificate',
                ],
            ],
        ],
        
        [
            'text' => 'Sidang PKL',
            'icon' => 'fas fa-gavel',
            'can'  => 'menu_sidang_siswa',
            'submenu' => [
                ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Upload Laporan', 'url' => 'sidang/laporan', 'icon' => 'fas fa-file-upload'],
                ['text' => 'Nilai Sidang', 'url' => 'sidang/nilai', 'icon' => 'fas fa-star'],
            ],
        ],
        [
            'text' => 'Bimbingan PKL',
            'icon' => 'fas fa-comments',
            'can' => 'pembimbing',
            'submenu' => [
                ['text' => 'Jadwal Bimbingan', 'url' => 'bimbingan', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Riwayat Bimbingan', 'url' => 'bimbingan/riwayat', 'icon' => 'fas fa-history'],
            ],
        ],
        [
            'text' => 'Penilaian Jurnal',
            'url' => 'jurnal',
            'icon' => 'fas fa-book-reader',
            'can' => 'pembimbing',
        ],

        [
            'text' => 'Dashboard',
            'url'  => 'dashboard',
            'icon' => 'fas fa-home',
            'can'  => 'pembimbing',
        ],

        [
            'text' => 'Pembekalan',
            'icon' => 'fas fa-user-tie',
            'can'  => 'menu_pembekalan_pembimbing',
            'submenu' => [
                ['text' => 'Materi', 'url' => 'pembekalan/materi', 'icon' => 'fas fa-book-open'],
                ['text' => 'Tugas', 'url' => 'pembekalan/tugas', 'icon' => 'fas fa-book'],
                ['text' => 'Kelompok Bimbingan', 'url' => 'kelompok-bimbingan', 'icon' => 'fas fa-layer-group'],
                ['text' => 'Nilai Tugas', 'url' => 'pembekalan/jawaban-siswa', 'icon' => 'fas fa-tasks'],
                ['text' => 'Input Absensi', 'url' => 'pembekalan/absensi/input', 'icon' => 'fas fa-user-check'],
                ['text' => 'Lihat Absensi', 'url' => 'pembekalan/absensi/riwayat', 'icon' => 'fas fa-user-check'],
                ['text' => 'Cek Kelengkapan', 'url' => 'pembekalan/kelengkapan-siswa', 'icon' => 'fas fa-user-tag'],
                ['text' => 'Input Sikap', 'url' => 'pembekalan/sikap/input', 'icon' => 'fas fa-notes-medical'],
                ['text' => 'Lihat Sikap', 'url' => 'pembekalan/sikap/riwayat', 'icon' => 'fas fa-notes-medical'],
                ['text' => 'Pembinaan', 'url' => 'pembekalan/pembinaan', 'icon' => 'fas fa-user-shield'],
                ['text' => 'Laporan', 'url' => 'pembekalan/laporan-pembekalan-pkl', 'icon' => 'fas fa-file-export'],
            ],
        ],
        [
            'text' => 'PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'menu_pkl_pembimbing',
            'submenu' => [
                ['text' => 'Resume Bulanan', 'url' => 'pkl/resume', 'icon' => 'fas fa-file-alt'],
                ['text' => 'Absensi Jurnal', 'url' => 'pkl/upload-absensi-jurnal', 'icon' => 'fas fa-upload'],
                ['text' => 'Absen Selfie', 'url' => 'absensi-selfie', 'icon' => 'fas fa-camera'],
                ['text' => 'Data Sertifikat', 'url' => 'sertifikat/data', 'icon' => 'fas fa-certificate'],
            ],
        ],
       
         [
             'text' => 'Sidang PKL',
             'icon' => 'fas fa-gavel',
             'can'  => 'menu_sidang_pembimbing',
             'submenu' => [
                 ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
                 ['text' => 'Siswa Siap Disidangkan', 'url' => 'sidang/siap-generate', 'icon' => 'fas fa-user-check'],
                 ['text' => 'Penilaian Sidang', 'url' => 'sidang/penilaian', 'icon' => 'fas fa-star'],
                 ['text' => 'Monitoring Laporan', 'url' => 'sidang/laporan/admin', 'icon' => 'fas fa-file-alt'],
             ],
         ],
        [
            'text' => 'Bimbingan PKL',
            'icon' => 'fas fa-comments',
            'can' => 'siswa',
            'submenu' => [
                ['text' => 'Pilih Jadwal', 'url' => 'bimbingan', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Riwayat Bimbingan', 'url' => 'bimbingan/riwayat', 'icon' => 'fas fa-history'],
            ],
        ],
        [
            'text' => 'Nilai Jurnal PKL',
            'url' => 'jurnal',
            'icon' => 'fas fa-book-reader',
            'can' => 'siswa',
        ],
        [
            'text' => 'Nilai Akhir PKL',
            'url' => 'penilaian-akhir/saya',
            'icon' => 'fas fa-award',
            'can' => 'siswa',
        ],

        [
            'text' => 'Monitoring',
            'icon' => 'fas fa-clipboard-check',
            'can'  => 'pembimbing',
            'submenu' => [
                [
                    'text' => 'Data Monitoring',
                    'url'  => 'monitoring',
                    'icon' => 'fas fa-tasks',
                ],
            ],
        ],

        [
            'text' => 'Evaluasi',
            'icon' => 'fas fa-chart-line',
            'can'  => 'pembimbing',
            'submenu' => [
                [
                    'text' => 'Penilaian Jurnal',
                    'url'  => 'evaluasi/jurnal',
                    'icon' => 'fas fa-book-reader',
                ],
                [
                    'text' => 'Penilaian Laporan',
                    'url'  => 'evaluasi/laporan-ppt',
                    'icon' => 'fas fa-file-powerpoint',
                ],
            ],
        ],

        // Menu role pimpinan/bidang (read-only; Sarpras mengelola ruangan)
        [
            'text' => 'Dashboard',
            'url'  => 'dashboard',
            'icon' => 'fas fa-home',
            'can'  => 'pimpinan',
        ],

        // Kepala Sekolah
        [
            'text' => 'PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'menu_pkl_kepala_sekolah',
            'submenu' => [
                ['text' => 'Tempat PKL', 'url' => 'tempat-pkl', 'icon' => 'fas fa-briefcase'],
                ['text' => 'Monitoring PKL', 'url' => 'monitoring', 'icon' => 'fas fa-eye'],
                ['text' => 'Absen Selfie', 'url' => 'absensi-selfie', 'icon' => 'fas fa-camera'],
            ],
        ],
        
        [
            'text' => 'Sidang PKL',
            'icon' => 'fas fa-gavel',
            'can'  => 'menu_sidang_kepala_sekolah',
            'submenu' => [
                ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Penilaian', 'url' => 'sidang/penilaian', 'icon' => 'fas fa-certificate'],
            ],
        ],
        [
            'text' => 'Data',
            'icon' => 'fas fa-database',
            'can'  => 'kepala_sekolah',
            'submenu' => [
                ['text' => 'Siswa', 'url' => 'siswa', 'icon' => 'fas fa-user-graduate'],
                ['text' => 'Pembimbing', 'url' => 'pembimbing', 'icon' => 'fas fa-users'],
                ['text' => 'Perusahaan', 'url' => 'perusahaan', 'icon' => 'fas fa-building'],
            ],
        ],

        // Waka Kurikulum
        [
            'text' => 'Pembekalan',
            'icon' => 'fas fa-chalkboard-teacher',
            'can'  => 'menu_pembekalan_waka_kurikulum',
            'submenu' => [
                ['text' => 'Materi', 'url' => 'pembekalan/materi', 'icon' => 'fas fa-book-open'],
                ['text' => 'Tugas', 'url' => 'pembekalan/tugas', 'icon' => 'fas fa-tasks'],
                ['text' => 'Jawaban Siswa', 'url' => 'pembekalan/jawaban-siswa', 'icon' => 'fas fa-clipboard-list'],
                ['text' => 'Laporan', 'url' => 'pembekalan/laporan', 'icon' => 'fas fa-file-alt'],
            ],
        ],
        
        [
            'text' => 'Sidang PKL',
            'icon' => 'fas fa-gavel',
            'can'  => 'menu_sidang_waka_kurikulum',
            'submenu' => [
                ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Kriteria Sidang', 'url' => 'sidang/kriteria', 'icon' => 'fas fa-list-ol'],
                ['text' => 'Penilaian', 'url' => 'sidang/penilaian', 'icon' => 'fas fa-certificate'],
            ],
        ],
        [
            'text' => 'Pembimbing',
            'icon' => 'fas fa-users',
            'can'  => 'waka_kurikulum',
            'submenu' => [
                ['text' => 'Data Pembimbing', 'url' => 'pembimbing', 'icon' => 'fas fa-users'],
                ['text' => 'Kelompok Bimbingan', 'url' => 'kelompok-bimbingan', 'icon' => 'fas fa-layer-group'],
                ['text' => 'Siswa', 'url' => 'siswa', 'icon' => 'fas fa-user-graduate'],
            ],
        ],

        // Waka Hubin
        [
            'text' => 'PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'menu_pkl_waka_hubin',
            'submenu' => [
                ['text' => 'Tempat PKL', 'url' => 'tempat-pkl', 'icon' => 'fas fa-briefcase'],
                ['text' => 'Cetak Tempat', 'url' => 'tempat-pkl/cetak', 'icon' => 'fas fa-print'],
                ['text' => 'Monitoring PKL', 'url' => 'monitoring', 'icon' => 'fas fa-eye'],
                ['text' => 'Cetak Monitoring', 'url' => 'monitoring/cetak', 'icon' => 'fas fa-print'],
                ['text' => 'Resume Bulanan', 'url' => 'pkl/resume', 'icon' => 'fas fa-file-alt'],
                ['text' => 'Absensi Jurnal', 'url' => 'pkl/upload-absensi-jurnal', 'icon' => 'fas fa-upload'],
                ['text' => 'Absen Selfie', 'url' => 'absensi-selfie', 'icon' => 'fas fa-camera'],
            ],
        ],
        [
            'text' => 'Industri',
            'icon' => 'fas fa-industry',
            'can'  => 'waka_hubin',
            'submenu' => [
                ['text' => 'Perusahaan', 'url' => 'perusahaan', 'icon' => 'fas fa-building'],
                ['text' => 'Rekap Wilayah', 'url' => 'perusahaan/rekap-wilayah', 'icon' => 'fas fa-map-marked-alt'],
                ['text' => 'Pembimbing Perusahaan', 'url' => 'pembimbing-perusahaan', 'icon' => 'fas fa-user-tie'],
                ['text' => 'Surat Izin', 'url' => 'surat-izin-ortu', 'icon' => 'fas fa-file-alt'],
            ],
        ],

        // Waka Kesiswaan
        [
            'text' => 'Pembekalan',
            'icon' => 'fas fa-chalkboard-teacher',
            'can'  => 'menu_pembekalan_waka_kesiswaan',
            'submenu' => [
                ['text' => 'Absensi', 'url' => 'pembekalan/absensi/riwayat', 'icon' => 'fas fa-user-check'],
                ['text' => 'Cek Kelengkapan', 'url' => 'pembekalan/kelengkapan-siswa', 'icon' => 'fas fa-user-tag'],
                ['text' => 'Sikap', 'url' => 'pembekalan/sikap/riwayat', 'icon' => 'fas fa-notes-medical'],
                ['text' => 'Pembinaan', 'url' => 'pembekalan/pembinaan', 'icon' => 'fas fa-user-shield'],
                ['text' => 'Laporan', 'url' => 'pembekalan/laporan', 'icon' => 'fas fa-file-alt'],
            ],
        ],
        [
            'text' => 'PKL',
            'icon' => 'fas fa-briefcase',
            'can'  => 'menu_pkl_waka_kesiswaan',
            'submenu' => [
                ['text' => 'Absen Selfie', 'url' => 'absensi-selfie', 'icon' => 'fas fa-camera'],
            ],
        ],
        [
            'text' => 'Data Siswa',
            'icon' => 'fas fa-user-graduate',
            'can'  => 'waka_kesiswaan',
            'url'  => 'siswa',
        ],

        // Sarana dan Prasarana
       
        [
            'text' => 'Sidang PKL',
            'icon' => 'fas fa-gavel',
            'can'  => 'menu_sidang_waka_sarpras',
            'submenu' => [
                ['text' => 'Ruangan', 'url' => 'sidang/ruangan', 'icon' => 'fas fa-door-open'],
                ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
            ],
        ],

        // Waka Bina Program
        [
            'text' => 'Pembekalan',
            'icon' => 'fas fa-chalkboard-teacher',
            'can'  => 'menu_pembekalan_waka_bina_program',
            'submenu' => [
                ['text' => 'Materi', 'url' => 'pembekalan/materi', 'icon' => 'fas fa-book-open'],
                ['text' => 'Tugas', 'url' => 'pembekalan/tugas', 'icon' => 'fas fa-tasks'],
                ['text' => 'Jawaban Siswa', 'url' => 'pembekalan/jawaban-siswa', 'icon' => 'fas fa-clipboard-list'],
                ['text' => 'Laporan', 'url' => 'pembekalan/laporan', 'icon' => 'fas fa-file-alt'],
            ],
        ],
        [
            'text' => 'Sidang PKL',
            'icon' => 'fas fa-gavel',
            'can'  => 'menu_sidang_waka_bina_program',
            'submenu' => [
                ['text' => 'Kriteria Sidang', 'url' => 'sidang/kriteria', 'icon' => 'fas fa-list-ol'],
                ['text' => 'Jadwal Sidang', 'url' => 'sidang/jadwal', 'icon' => 'fas fa-calendar-alt'],
                ['text' => 'Penilaian', 'url' => 'sidang/penilaian', 'icon' => 'fas fa-certificate'],
            ],
        ],
        [
            'text' => 'Program Keahlian',
            'icon' => 'fas fa-graduation-cap',
            'can'  => 'waka_bina_program',
            'submenu' => [
                ['text' => 'Jurusan', 'url' => 'jurusan', 'icon' => 'fas fa-graduation-cap'],
                ['text' => 'Kelas', 'url' => 'kelas', 'icon' => 'fas fa-chalkboard-teacher'],
                ['text' => 'Siswa', 'url' => 'siswa', 'icon' => 'fas fa-user-graduate'],
            ],
        ],

        // Wali Kelas
        [
            'text' => 'Nilai Siswa Kelas',
            'url'  => 'wali-kelas/nilai',
            'icon' => 'fas fa-clipboard-check',
            'can'  => 'wali_kelas',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/js/select2.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/select2/4.0.3/css/select2.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'RoleReadonly' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => true,
                    'location' => 'css/role-readonly.css',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];
