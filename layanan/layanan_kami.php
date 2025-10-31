<?php
// Include file koneksi database
require_once '../koneksi.php';

// Ambil data layanan dari database menggunakan fungsi dari koneksi.php
try {
    $result = dbQuery("SELECT * FROM layanan ORDER BY id DESC");
    $row_count = 0;
    
    if ($result && !is_array($result)) { // Jika bukan array error
        $row_count = $result->num_rows;
    } elseif (is_array($result) && isset($result['success']) && !$result['success']) {
        // Handle query error
        error_log("Query error: " . $result['error']);
        $row_count = 0;
    }
} catch (Exception $e) {
    error_log("Error fetching services: " . $e->getMessage());
    $row_count = 0;
    $result = false;
}

// Cek apakah tabel exist
try {
    $table_check = dbQuery("SHOW TABLES LIKE 'layanan'");
    $table_exists = ($table_check && !is_array($table_check) && $table_check->num_rows > 0);
} catch (Exception $e) {
    $table_exists = false;
    error_log("Error checking table: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Layanan Kami - Batam Aerocity</title>

    <link rel="icon" href="../images/logo_BA.jpeg" type="image/jpeg" />

    <!-- External CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" 
          integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css" />

    <style>
        /* Hero Section */
        .layanan-hero {
            background: linear-gradient(135deg, #1c5daa 0%, #0d4a8a 100%);
            color: white;
            padding: 100px 0 60px;
            margin-bottom: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
            min-height: 350px;
            display: flex;
            align-items: center;
        }

        .layanan-hero .container {
            position: relative;
            z-index: 3;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            color: white;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }

        .page-subtitle {
            font-size: 1.1rem;
            font-weight: 400;
            max-width: 700px;
            margin: 0 auto 30px;
            color: rgba(255, 255, 255, 0.95);
            line-height: 1.6;
        }

        /* Layanan Card */
        .layanan-card {
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #e0e0e0;
            border-radius: 12px;
            overflow: hidden;
            height: 100%;
        }
        
        .layanan-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(28, 93, 170, 0.15);
        }
        
        .card-title {
            color: #1C5DAA;
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 15px;
        }
        
        /* PERUBAHAN: Button harga warna biru */
        .harga-layanan {
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            margin-top: auto;
            padding-top: 15px;
            text-align: center;
            background: linear-gradient(135deg, #1c5daa 0%, #0d4a8a 100%);
            padding: 12px;
            border-radius: 8px;
            border: 2px solid #1c5daa;
        }

        /* B-FAST Section */
        .section-bfast {
            background: linear-gradient(135deg, #f0f7ff 0%, #ffffff 100%);
            padding: 60px 0;
            margin-top: 60px;
            border-top: 1px solid #e0e0e0;
        }
        
        .bfast-images {
            display: flex;
            justify-content: center;
            gap: 30px;
            margin: 40px 0;
            flex-wrap: wrap;
        }

        .bfast-img {
            max-width: 300px;
            width: 100%;
            height: auto;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .bfast-img:hover {
            transform: scale(1.05);
        }

        .btn-group {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
            flex-wrap: wrap;
        }
        
        .btn-download, .btn-website {
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 1rem;
        }
        
        .btn-download {
            background: linear-gradient(135deg, #1c5daa 0%, #0d4a8a 100%);
            color: white;
            border: 2px solid #1c5daa;
        }
        
        .btn-download:hover {
            background: linear-gradient(135deg, #0d4a8a 0%, #1c5daa 100%);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(28, 93, 170, 0.4);
            color: white;
        }
        
        .btn-website {
            background: transparent;
            color: #1c5daa;
            border: 2px solid #1c5daa;
        }
        
        .btn-website:hover {
            background: #1c5daa;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(28, 93, 170, 0.3);
        }

        /* Debug Info */
        .debug-info {
            font-size: 0.8rem;
        }
    </style> 
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#">
                <img src="../images/logo_BA.png" alt="Logo Batam Aerocity" class="logo-img" />
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Beranda</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Tentang Kami</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../tentang_kami/latar_belakang.html">Latar Belakang</a></li>
                            <li><a class="dropdown-item" href="../tentang_kami/tugas_fungsi.html">Tugas dan Fungsi</a></li>
                            <li><a class="dropdown-item" href="../tentang_kami/struktur_organisasi.html">Struktur Organisasi</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle active" href="#" data-bs-toggle="dropdown">Layanan</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../layanan/layanan_kami.php">Layanan Kami</a></li>
                            <li><a class="dropdown-item" href="../layanan/kemitraan.html">Kemitraan</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../galeri.php">Galeri</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../kontak.html">Kontak</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Hero Section -->
        <section class="layanan-hero">
            <div class="container">
                <h1 class="page-title">Layanan Kami</h1>
                <p class="page-subtitle">
                    Temukan berbagai layanan unggulan yang kami sediakan untuk mendukung 
                    kegiatan bisnis dan pengembangan kawasan Batam Aerocity.
                </p>
            </div>
        </section>

        <!-- Layanan Section -->
        <section class="layanan-section">
            <div class="container">
                <!-- Debug Info (Hanya tampil jika development) -->
                <?php if (false): // Set true untuk development ?>
                <div class="row mb-3">
                    <div class="col-12">
                        <div class="alert alert-info debug-info">
                            Status: <?php echo $result ? "Query berhasil. Jumlah data: {$row_count}" : "Query gagal"; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="row g-4">
                    <?php if ($result && $row_count > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <?php
                            // Cari path gambar yang valid
                            $gambar_path = $row['foto_layanan'];
                            $gambar_final = '../images/placeholder.jpg';
                            
                            $possible_paths = [
                                $gambar_path,
                                '../admin/foto/' . basename($gambar_path),
                                '../admin/' . $gambar_path,
                                'admin/foto/' . basename($gambar_path),
                                'foto/' . basename($gambar_path),
                                '../images/placeholder.jpg' // fallback
                            ];
                            
                            foreach ($possible_paths as $path) {
                                if (file_exists($path)) {
                                    $gambar_final = $path;
                                    break;
                                }
                            }

                            // Handle harga range
                            $harga_awal = isset($row['harga_awal']) ? $row['harga_awal'] : $row['harga_layanan'];
                            $harga_akhir = $row['harga_layanan'];
                            ?>
                            
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                <div class="card layanan-card h-100">
                                    <img src="<?php echo htmlspecialchars($gambar_final); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($row['nama_layanan']); ?>"
                                         style="height: 200px; object-fit: cover;"
                                         onerror="this.src='../images/placeholder.jpg'">
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title"><?php echo htmlspecialchars($row['nama_layanan']); ?></h5>
                                        <p class="card-text flex-grow-1"><?php echo htmlspecialchars($row['deskripsi']); ?></p>
                                        <div class="harga-layanan">
                                            <?php if ($harga_awal == $harga_akhir): ?>
                                                <strong>Rp <?php echo number_format($harga_awal, 0, ',', '.'); ?></strong>
                                            <?php else: ?>
                                                <strong>
                                                    Rp <?php echo number_format($harga_awal, 0, ',', '.'); ?> - 
                                                    Rp <?php echo number_format($harga_akhir, 0, ',', '.'); ?>
                                                </strong>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                            <h4 class="text-muted">Tidak ada layanan tersedia</h4>
                            <p class="text-muted">Silakan hubungi administrator untuk informasi lebih lanjut.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- BFAST Section -->
        <section class="section-bfast">
            <div class="container">
                <div class="text-center mb-5">
                    <h3 class="fw-bold mb-3" style="color:#1C5DAA;">B-FAST</h3>
                    <p class="lead mb-4" style="max-width: 800px; margin: 0 auto;">
                        Batam Facilities Superapp. Menyediakan lebih dari 10 jenis fasilitas yang siap membantu Anda 
                        dalam memenuhi kebutuhan gaya hidup melalui solusi menyeluruh untuk berbagai kebutuhan.
                    </p>
                </div>

                <div class="bfast-images">
                    <img src="../images/bfast1.png" alt="B-FAST App Screenshot 1" class="bfast-img" />
                    <img src="../images/bfast2.png" alt="B-FAST App Screenshot 2" class="bfast-img" />
                </div>

                <div class="btn-group">
                    <a href="https://play.google.com/store/apps/details?id=id.go.bpbatam.bfast&hl=id" 
                       target="_blank" 
                       class="btn-download">
                        <i class="fab fa-google-play me-2"></i>Download di Play Store
                    </a>

                    <a href="https://b-fast.bpbatam.go.id/" 
                       target="_blank" 
                       class="btn-website">
                        <i class="fas fa-globe me-2"></i>Kunjungi Website
                    </a>
                </div>
            </div>
        </section>
    </div>

    <!-- Footer Desktop -->
    <footer class="text-white pt-4 pb-2 footer-desktop">
        <div class="container">
            <div class="row footer-grid">
                <!-- Logo dan Deskripsi -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="footer-info-section">
                        <img src="../images/aerocity_logo.png" alt="Batam Aerocity" class="footer-logo" />
                        <p class="footer-description">
                            Direktorat Pengelolaan Kawasan Bandara merupakan salah satu unit usaha di bawah Anggota Kedeputian Bidang Pengelolaan Bandara, Pelabuhan, dan Lalu Lintas Barang, yang memiliki tupoksi melaksanakan perumusan, pengawasan pembangunan, pengendalian kerja sama, operasional aset kawasan dan pengawasan pengelolaan kawasan Bandar Udara Hang Nadim Batam.
                        </p>
                        <div class="social-icons mt-3">
                            <a href="https://www.facebook.com/share/1B16ggstpr/?mibextid=wwXIfr" 
                               class="text-white" target="_blank" rel="noopener noreferrer" title="Facebook">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="https://www.instagram.com/bpbatam?igsh=MWJwMzlkNzBhb3AzOQ==" 
                               class="text-white" target="_blank" rel="noopener noreferrer" title="Instagram">
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a href="https://www.youtube.com/@BPBATAMBIFZA"
                               class="text-white"
                               target="_blank"
                               rel="noopener noreferrer"
                               title="YouTube">
                                <i class="bi bi-youtube"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tautan Cepat -->
                <div class="col-lg-2 col-md-6 mb-4">
                    <div class="footer-info-section">
                        <h5>TAUTAN CEPAT</h5>
                        <ul class="footer-links">
                            <li><a href="../index.php">Beranda</a></li>
                            <li><a href="../tentang_kami/latar_belakang.html">Tentang Kami</a></li>
                            <li><a href="../layanan/layanan_kami.php">Layanan</a></li>
                            <li><a href="../galeri.php">Galeri</a></li>
                            <li><a href="../kontak.html">Kontak</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Kantor Pusat -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="footer-info-section">
                        <h5>KANTOR PUSAT</h5>
                        <p>
                            <i class="bi bi-geo-alt"></i> Jl. Hang Nadim No.01, Batu Besar, Batam
                        </p>
                        <div class="mini-map">
                            <div id="footer-map"></div>
                            <a href="https://maps.google.com/?q=Bandara+Hang+Nadim,Batam" 
                               class="map-link" target="_blank">
                                <i class="bi bi-arrow-up-right-square me-1"></i> Lihat peta lebih besar
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Jam Operasional -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="footer-info-section">
                        <h5>JAM OPERASIONAL</h5>
                        <p><strong>Senin - Jumat</strong></p>
                        <p>07:30 - 16:30 WIB</p>
                        <p><strong>Sabtu - Minggu</strong></p>
                        <p>Tutup</p>

                        <div class="mt-4">
                            <h5>LAYANAN CEPAT</h5>
                            <p><i class="bi bi-telephone-outbound"></i> +62 778 - 462 048</p>
                            <p><i class="bi bi-envelope-paper"></i> batamaerocity@bpbatam.go.id</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <p class="footer-copyright">
                        Copyright © 2025 Batam Aerocity, All Rights Reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Footer Mobile -->
    <footer class="text-white pt-4 pb-2 footer-mobile">
        <div class="container">
            <div class="footer-info-section">
                <img src="../images/aerocity_logo.png" alt="Batam Aerocity" class="footer-logo" />
                <p class="footer-description">
                   Direktorat Pengelolaan Kawasan Bandara merupakan salah satu unit usaha di bawah Anggota Kedeputian Bidang Pengelolaan Bandara, Pelabuhan, dan Lalu Lintas Barang, yang memiliki tupoksi melaksanakan perumusan, pengawasan pembangunan, pengendalian kerja sama, operasional aset kawasan dan pengawasan pengelolaan kawasan Bandar Udara Hang Nadim Batam.
                </p>
                <div class="social-icons">
                    <a href="https://www.facebook.com/share/1B16ggstpr/?mibextid=wwXIfr" 
                       class="text-white" target="_blank" rel="noopener noreferrer" title="Facebook">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://www.instagram.com/bpbatam?igsh=MWJwMzlkNzBhb3AzOQ==" 
                       class="text-white" target="_blank" rel="noopener noreferrer" title="Instagram">
                        <i class="bi bi-instagram"></i>
                    </a>
                    <a href="https://www.youtube.com/@BPBATAMBIFZA"
                       class="text-white"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="YouTube">
                        <i class="bi bi-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- Accordion untuk Mobile -->
            <div class="accordion footer-accordion" id="footerAccordion">
                <!-- Tautan Cepat -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                            Tautan Cepat
                        </button>
                    </h2>
                    <div id="collapseOne" class="accordion-collapse collapse" data-bs-parent="#footerAccordion">
                        <div class="accordion-body">
                            <ul class="footer-links">
                                <li><a href="../index.php">Beranda</a></li>
                                <li><a href="../tentang_kami/latar_belakang.html">Tentang Kami</a></li>
                                <li><a href="../layanan/layanan_kami.php">Layanan</a></li>
                                <li><a href="../galeri.php">Galeri</a></li>
                                <li><a href="../kontak.html">Kontak</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Kantor Pusat -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                            Kantor Pusat
                        </button>
                    </h2>
                    <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#footerAccordion">
                        <div class="accordion-body">
                            <p>
                                <i class="bi bi-geo-alt"></i> Jl. Hang Nadim No.01, Batu Besar, Batam
                            </p>
                            <div class="mini-map">
                                <div id="footer-map-mobile"></div>
                                <a href="https://maps.google.com/?q=Bandara+Hang+Nadim,Batam" 
                                   class="map-link" target="_blank">
                                    <i class="bi bi-arrow-up-right-square me-1"></i> Lihat peta lebih besar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Jam Operasional & Layanan Cepat -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree">
                            Jam Operasional & Layanan
                        </button>
                    </h2>
                    <div id="collapseThree" class="accordion-collapse collapse" data-bs-parent="#footerAccordion">
                        <div class="accordion-body">
                            <h6>JAM OPERASIONAL</h6>
                            <p><strong>Senin - Jumat</strong></p>
                            <p>07:30 - 16:30 WIB</p>
                            <p><strong>Sabtu - Minggu</strong></p>
                            <p>Tutup</p>

                            <h6 class="mt-3">LAYANAN CEPAT</h6>
                            <p><i class="bi bi-telephone-outbound"></i> +62 778 - 462 048</p>
                            <p><i class="bi bi-envelope-paper"></i> batamaerocity@bpbatam.go.id</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Copyright -->
            <div class="row">
                <div class="col-12">
                    <p class="footer-copyright">
                        Copyright © 2025 Batam Aerocity, All Rights Reserved.
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Peta Footer
    let mapDesktop = null;
    let mapMobile = null;

    function initFooterMap() {
        // Koordinat Bandara Hang Nadim yang lebih akurat
        const hangNadimCoords = [1.120826, 104.112638];
        
        console.log('Menginisialisasi peta...');
        
        // Peta Desktop
        const footerMapElement = document.getElementById("footer-map");
        if (footerMapElement) {
            try {
                // Bersihkan elemen peta
                footerMapElement.innerHTML = '';
                
                // Hapus instance leaflet sebelumnya jika ada
                if (footerMapElement._leaflet_id) {
                    delete L.Map.Instances[footerMapElement._leaflet_id];
                }
                
                console.log('Membuat peta desktop...');
                mapDesktop = L.map("footer-map", {
                    zoomControl: true,
                    dragging: true,
                    scrollWheelZoom: false,
                    tap: false
                }).setView(hangNadimCoords, 15); // Zoom level 15 lebih dekat
                
                L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    maxZoom: 18,
                    minZoom: 10
                }).addTo(mapDesktop);
                
                // Tambahkan marker untuk desktop
                L.marker(hangNadimCoords)
                    .addTo(mapDesktop)
                    .bindPopup(`
                        <div style="text-align: center;">
                            <strong>Kantor</strong><br>
                            <small>Direktorat Pengelolaan Kawasan Bandara</small>
                        </div>
                    `)
                    .openPopup();
                    
                console.log('Peta desktop berhasil dibuat');
                    
            } catch (error) {
                console.error('Error peta desktop:', error);
                footerMapElement.innerHTML = 
                    '<div style="padding: 40px; text-align: center; color: #666;">' +
                    '<i class="bi bi-map" style="font-size: 2rem;"></i><br>' +
                    '📍 Peta Lokasi Bandara Hang Nadim<br>' +
                    '<small>Tidak dapat memuat peta interaktif</small>' +
                    '</div>';
            }
        } else {
            console.error('Element #footer-map tidak ditemukan');
        }
        
        // Peta Mobile
        const footerMapMobileElement = document.getElementById("footer-map-mobile");
        if (footerMapMobileElement) {
            try {
                // Bersihkan elemen peta
                footerMapMobileElement.innerHTML = '';
                
                // Hapus instance leaflet sebelumnya jika ada
                if (footerMapMobileElement._leaflet_id) {
                    delete L.Map.Instances[footerMapMobileElement._leaflet_id];
                }
                
                console.log('Membuat peta mobile...');
                mapMobile = L.map("footer-map-mobile", {
                    zoomControl: true,
                    dragging: true,
                    scrollWheelZoom: false,
                    tap: false
                }).setView(hangNadimCoords, 15); // Zoom level 15 lebih dekat
                
                L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    maxZoom: 18,
                    minZoom: 10
                }).addTo(mapMobile);
                
                // Tambahkan marker untuk mobile
                L.marker(hangNadimCoords)
                    .addTo(mapMobile)
                    .bindPopup(`
                        <div style="text-align: center;">
                            <strong>Kantor</strong><br>
                            <small>Direktorat Pengelolaan Kawasan Bandara</small>
                        </div>
                    `)
                    .openPopup();
                    
                console.log('Peta mobile berhasil dibuat');
                    
            } catch (error) {
                console.error('Error peta mobile:', error);
                footerMapMobileElement.innerHTML = 
                    '<div style="padding: 40px; text-align: center; color: #666;">' +
                    '<i class="bi bi-map" style="font-size: 2rem;"></i><br>' +
                    '📍 Peta Lokasi Bandara Hang Nadim<br>' +
                    '<small>Tidak dapat memuat peta interaktif</small>' +
                    '</div>';
            }
        } else {
            console.error('Element #footer-map-mobile tidak ditemukan');
        }
        
        // Perbaikan ukuran peta setelah render
        setTimeout(() => {
            console.log('Memperbaiki ukuran peta...');
            if (mapDesktop) {
                mapDesktop.invalidateSize();
                console.log('Peta desktop di-resize');
            }
            if (mapMobile) {
                mapMobile.invalidateSize();
                console.log('Peta mobile di-resize');
            }
        }, 1000);
    }

    // Inisialisasi saat dokumen siap
    document.addEventListener("DOMContentLoaded", function() {
        console.log('DOM Content Loaded');
        
        // Active nav link
        const currentPath = window.location.pathname;
        document.querySelectorAll(".navbar .nav-link").forEach((link) => {
            if (currentPath.includes(link.getAttribute("href"))) {
                link.classList.add("active");
            }
        });
        
        // Tunggu sedikit lebih lama untuk memastikan semua element sudah render
        setTimeout(() => {
            console.log('Memulai inisialisasi peta...');
            initFooterMap();
        }, 500);
    });

    // Juga inisialisasi ulang peta saat window di-resize
    window.addEventListener('resize', function() {
        console.log('Window resized, memperbaiki peta...');
        setTimeout(() => {
            if (mapDesktop) mapDesktop.invalidateSize();
            if (mapMobile) mapMobile.invalidateSize();
        }, 300);
    });

    // Fallback: Coba inisialisasi lagi setelah 3 detik jika masih gagal
    setTimeout(() => {
        const footerMapElement = document.getElementById("footer-map");
        const footerMapMobileElement = document.getElementById("footer-map-mobile");
        
        // Cek jika peta masih kosong
        if (footerMapElement && footerMapElement.innerHTML === '') {
            console.log('Fallback: Menginisialisasi ulang peta desktop');
            initFooterMap();
        }
        
        if (footerMapMobileElement && footerMapMobileElement.innerHTML === '') {
            console.log('Fallback: Menginisialisasi ulang peta mobile');
            initFooterMap();
        }
    }, 3000);
    </script>
</body>
</html>

<?php
// Tutup koneksi
if (isset($koneksi)) {
    $koneksi->close();
}