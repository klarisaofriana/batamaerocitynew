<?php
require_once 'koneksi.php';

// Ambil data galeri langsung dari database untuk PHP rendering
$galeri_data = [];
$result = dbQuery("SELECT * FROM galeri ORDER BY tanggal_upload DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $galeri_data[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Galeri - Batam Aerocity</title>

    <link rel="icon" href="images/logo_BA.jpeg" type="image/jpeg" />

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />

    <!-- Font Awesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" />

    <!-- Leaflet CSS untuk Peta -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css" />

    <style>
        :root {
            --primary-color: #1c5daa;
            --secondary-color: #f8a01c;
            --light-color: #f0f7ff;
            --dark-color: #333;
            --accent-color: #f7b54f;
            --text-color: #333;
            --light-text: #6c757d;
            --card-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
            --card-shadow-hover: 0 15px 30px rgba(0, 0, 0, 0.12);
            --transition: all 0.3s ease;
        }

        body {
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
            background-color: #f9fafc;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            padding-top: 80px;
        }

        .galeri-hero {
            background: linear-gradient(135deg, rgba(28, 93, 170, 0.85), rgba(28, 93, 170, 0.7)),
                url("https://images.unsplash.com/photo-1436491865332-7a61a109cc05?ixlib=rb-4.0.3&auto=format&fit=crop&w=1600&q=80") center/cover no-repeat;
            color: white;
            padding: 80px 0 60px;
            margin-bottom: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
            min-height: 400px;
            display: flex;
            align-items: center;
        }

        .galeri-title {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 20px;
            color: white;
            text-shadow: 2px 2px 8px rgba(0, 0, 0, 0.4);
            animation: fadeInUp 1s ease-out;
        }

        .galeri-subtitle {
            font-size: 1.1rem;
            font-weight: 400;
            max-width: 700px;
            margin: 0 auto 30px;
            color: rgba(255, 255, 255, 0.95);
            line-height: 1.6;
            animation: fadeInUp 1s ease-out 0.3s both;
        }

        .galeri-button {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #e69100 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            font-size: 15px;
            font-weight: 600;
            border-radius: 50px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(248, 160, 28, 0.4);
        }

        .galeri-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(248, 160, 28, 0.6);
            color: white;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .galeri-section {
            padding: 60px 0;
        }

        .galeri-filter {
            margin-bottom: 30px;
            text-align: center;
        }

        .filter-btn {
            background: white;
            border: 1px solid #ddd;
            padding: 8px 20px;
            margin: 0 5px 10px;
            border-radius: 30px;
            transition: var(--transition);
            font-weight: 500;
            cursor: pointer;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .galeri-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .galeri-item {
            position: relative;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: var(--transition);
            background-color: white;
            height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .galeri-item:hover {
            transform: translateY(-10px);
            box-shadow: var(--card-shadow-hover);
        }

        .galeri-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* PERUBAHAN UTAMA: Keterangan tampil langsung */
        .galeri-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.8));
            color: white;
            padding: 15px 12px 12px;
            transform: translateY(0); /* Tampil langsung */
            transition: var(--transition);
        }

        /* Efek hover opsional untuk memperjelas */
        .galeri-item:hover .galeri-caption {
            background: linear-gradient(transparent, rgba(0, 0, 0, 0.9));
            padding: 18px 15px 15px;
        }

        .caption-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
            line-height: 1.3;
        }

        .caption-desc {
            font-size: 0.85rem;
            opacity: 0.9;
            line-height: 1.4;
            margin-bottom: 8px;
        }

        .caption-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.75rem;
            opacity: 0.8;
        }

        .kategori-badge {
            background: var(--primary-color);
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.7rem;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--light-text);
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }

        .empty-state h3 {
            margin-bottom: 15px;
            color: var(--primary-color);
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: var(--light-text);
        }

        /* Hide desktop footer on mobile */
        @media (max-width: 991.98px) {
            .footer-desktop {
                display: none !important;
            }
        }

        /* Show mobile footer on mobile */
        @media (max-width: 991.98px) {
            .footer-mobile {
                display: block !important;
            }
        }

        /* Hide mobile footer on desktop */
        @media (min-width: 992px) {
            .footer-mobile {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding-top: 66px;
            }

            .galeri-hero {
                padding: 60px 0 40px;
                min-height: 300px;
            }

            .galeri-title {
                font-size: 2rem;
            }

            .galeri-subtitle {
                font-size: 1rem;
            }

            .galeri-section {
                padding: 40px 0;
            }

            .galeri-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 15px;
            }

            .galeri-item {
                height: 200px;
            }

            .caption-title {
                font-size: 0.9rem;
            }

            .caption-desc {
                font-size: 0.8rem;
            }
        }

        /* Untuk gambar yang sangat pendek, pastikan caption tidak menutupi terlalu banyak */
        @media (max-height: 600px) {
            .galeri-item {
                height: 180px;
            }
            
            .galeri-caption {
                padding: 10px 8px 8px;
            }
            
            .caption-title {
                font-size: 0.85rem;
            }
            
            .caption-desc {
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="images/logo_BA.png" alt="Logo Batam Aerocity" />
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Tentang Kami</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="tentang_kami/latar_belakang.html">Latar Belakang</a></li>
                            <li><a class="dropdown-item" href="tentang_kami/tugas_fungsi.html">Tugas dan Fungsi</a></li>
                            <li><a class="dropdown-item" href="tentang_kami/struktur_organisasi.html">Struktur Organisasi</a></li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Layanan</a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="layanan/layanan_kami.php">Layanan Kami</a></li>
                            <li><a class="dropdown-item" href="layanan/kemitraan.html">Kemitraan</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="galeri.php">Galeri</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kontak.html">Kontak</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Hero Section untuk Galeri -->
        <section class="galeri-hero">
            <div class="container">
                <h1 class="galeri-title">Galeri Batam Aerocity</h1>
                <p class="galeri-subtitle">
                    Jelajahi koleksi foto dan dokumentasi kegiatan dan acara yang
                    mencerminkan perkembangan dan aktivitas di kawasan Batam Aerocity.
                </p>
               <div class="galeri-cta">
    <a href="https://bpbatam.go.id/publikasi/galeri-foto/" class="galeri-button" target="_blank">
        <i class="fas fa-images me-2"></i>Lihat Galeri
    </a>
</div>
            </div>
        </section>

        <!-- Galeri Section -->
        <section class="galeri-section" id="galeri-section">
            <div class="container">
                <!-- Filter Kategori -->
                <div class="galeri-filter">
                    <button class="filter-btn active" data-filter="all">Semua</button>
                    <button class="filter-btn" data-filter="kegiatan">Kegiatan</button>
                    <button class="filter-btn" data-filter="acara">Acara</button>
                </div>

                <!-- PHP RENDERED CONTENT -->
                <?php if (!empty($galeri_data)): ?>
                    <div class="galeri-grid" id="galeriGrid">
                        <?php foreach ($galeri_data as $foto): ?>
                            <?php
                            $image_path = "uploads/galeri/" . $foto['nama_file'];
                            $file_exists = file_exists($image_path);
                            $deskripsi = $foto['deskripsi'] ?? '';
                            $tanggal = date('d M Y', strtotime($foto['tanggal_upload']));
                            ?>
                            <div class="galeri-item" data-category="<?php echo $foto['kategori'] ?? 'umum'; ?>">
                                <?php if ($file_exists): ?>
                                    <img src="<?php echo $image_path; ?>" 
                                         alt="<?php echo htmlspecialchars($foto['judul']); ?>"
                                         onerror="this.style.display='none';">
                                <?php else: ?>
                                    <div style="width:100%;height:100%;background:#f8f9fa;display:flex;align-items:center;justify-content:center;">
                                        <i class="fas fa-image fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Keterangan yang tampil langsung -->
                                <div class="galeri-caption">
                                    <div class="caption-title"><?php echo htmlspecialchars($foto['judul']); ?></div>
                                    <?php if (!empty($deskripsi)): ?>
                                        <div class="caption-desc">
                                            <?php 
                                            echo strlen($deskripsi) > 80 
                                                ? substr($deskripsi, 0, 80) . '...' 
                                                : $deskripsi; 
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="caption-meta">
                                        <?php if (!empty($foto['kategori'])): ?>
                                            <span class="kategori-badge"><?php echo ucfirst($foto['kategori']); ?></span>
                                        <?php endif; ?>
                                        <span><?php echo $tanggal; ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-images"></i>
                        <h3></h3>
                        <p></p>
                    </div>
                <?php endif; ?>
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
                        <img src="images/aerocity_logo.png" alt="Batam Aerocity" class="footer-logo" />
                        <p class="footer-description">
                            Direktorat Pengelolaan Kawasan Bandara merupakan salah satu unit usaha di bawah Anggota Kedeputian Bidang Pengelolaan Bandara, Pelabuhan, dan Lalu Lintas Barang, yang memiliki tupoksi melaksanakan perumusan, pengawasan pembangunan, pengendalian kerja sama, operasional aset kawasan dan pengawasan pengelolaan kawasan Bandar Udara Hang Nadim Batam.
                        </p>
                        <div class="social-icons mt-3">
                            <a href="https://www.facebook.com/share/1B16ggstpr/?mibextid=wwXIfr" class="text-white" target="_blank" rel="noopener noreferrer" title="Facebook">
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a href="https://www.instagram.com/bpbatam?igsh=MWJwMzlkNzBhb3AzOQ==" class="text-white" target="_blank" rel="noopener noreferrer" title="Instagram">
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a href="https://www.youtube.com/@BPBATAMBIFZA" class="text-white" target="_blank" rel="noopener noreferrer" title="YouTube">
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
                            <li><a href="index.php">Beranda</a></li>
                            <li><a href="tentang_kami/latar_belakang.html">Tentang Kami</a></li>
                            <li><a href="layanan/layanan_kami.php">Layanan</a></li>
                            <li><a href="galeri.php">Galeri</a></li>
                            <li><a href="kontak.html">Kontak</a></li>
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
                            <a href="https://maps.google.com/?q=Bandara+Hang+Nadim,Batam" class="map-link" target="_blank">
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
                <img src="images/aerocity_logo.png" alt="Batam Aerocity" class="footer-logo" />
                <p class="footer-description">
                   Direktorat Pengelolaan Kawasan Bandara merupakan salah satu unit usaha di bawah Anggota Kedeputian Bidang Pengelolaan Bandara, Pelabuhan, dan Lalu Lintas Barang, yang memiliki tupoksi melaksanakan perumusan, pengawasan pembangunan, pengendalian kerja sama, operasional aset kawasan dan pengawasan pengelolaan kawasan Bandar Udara Hang Nadim Batam.
                </p>
                <div class="social-icons">
                    <a href="https://www.facebook.com/share/1B16ggstpr/?mibextid=wwXIfr" class="text-white" target="_blank" rel="noopener noreferrer" title="Facebook">
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a href="https://www.instagram.com/bpbatam?igsh=MWJwMzlkNzBhb3AzOQ==" class="text-white" target="_blank" rel="noopener noreferrer" title="Instagram">
                        <i class="bi bi-instagram"></i>
                    </a>
                    <a href="https://www.youtube.com/@BPBATAMBIFZA" class="text-white" target="_blank" rel="noopener noreferrer" title="YouTube">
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
                                <li><a href="index.php">Beranda</a></li>
                                <li><a href="tentang_kami/latar_belakang.html">Tentang Kami</a></li>
                                <li><a href="layanan/layanan_kami.php">Layanan</a></li>
                                <li><a href="galeri.php">Galeri</a></li>
                                <li><a href="kontak.html">Kontak</a></li>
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
                                <a href="https://maps.google.com/?q=Bandara+Hang+Nadim,Batam" class="map-link" target="_blank">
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
        // Peta Footer untuk Desktop
        function initFooterMap() {
            const hangNadimCoords = [1.120826, 104.112638];
            const footerMapElement = document.getElementById("footer-map");
            
            if (footerMapElement) {
                try {
                    const map = L.map("footer-map").setView(hangNadimCoords, 16);
                    
                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                        attribution: "&copy; OpenStreetMap",
                        maxZoom: 18,
                    }).addTo(map);

                    L.marker(hangNadimCoords)
                        .addTo(map)
                        .bindPopup(
                `
              <div style="text-align: center;">
                <strong>Kantor</strong><br>
                <small>Direktorat Pengelolaan Kawasan Bandara</small>
              </div>
            `
              )
                        .openPopup();

                    setTimeout(() => map.invalidateSize(), 500);
                } catch (error) {
                    footerMapElement.innerHTML = '<div style="padding:40px;text-align:center;color:#666;">📍 Peta Lokasi</div>';
                }
            }
        }

        // Peta Footer untuk Mobile
        let mapMobile = null;

        function initFooterMapMobile() {
            const hangNadimCoords = [1.120826, 104.112638];
            const footerMapMobileElement = document.getElementById("footer-map-mobile");
            
            if (footerMapMobileElement) {
                try {
                    footerMapMobileElement.innerHTML = "";

                    if (footerMapMobileElement._leaflet_id) {
                        delete L.Map.Instances[footerMapMobileElement._leaflet_id];
                    }

                    mapMobile = L.map("footer-map-mobile", {
                        zoomControl: true,
                        dragging: true,
                        scrollWheelZoom: false,
                        tap: false,
                    }).setView(hangNadimCoords, 15);

                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                        maxZoom: 18,
                        minZoom: 10,
                    }).addTo(mapMobile);

                    L.marker(hangNadimCoords)
                        .addTo(mapMobile)
                        .bindPopup(
                            `
                            <div style="text-align: center;">
                                <strong>Kantor</strong><br>
                                <small>Direktorat Pengelolaan Kawasan Bandara</small>
                            </div>
                            `
                        )
                        .openPopup();
                } catch (error) {
                    console.error("Error peta mobile:", error);
                    footerMapMobileElement.innerHTML =
                        '<div style="padding: 40px; text-align: center; color: #666;">' +
                        '<i class="bi bi-map" style="font-size: 2rem;"></i><br>' +
                        "📍 Peta Lokasi Bandara Hang Nadim<br>" +
                        "<small>Tidak dapat memuat peta interaktif</small>" +
                        "</div>";
                }
            }
        }

        // Filter Functionality
        document.addEventListener('DOMContentLoaded', function() {
            const filterButtons = document.querySelectorAll('.filter-btn');
            
            filterButtons.forEach(button => {
                button.addEventListener('click', function() {
                    // Remove active class from all buttons
                    filterButtons.forEach(btn => btn.classList.remove('active'));
                    // Add active class to clicked button
                    this.classList.add('active');
                    
                    const filterValue = this.getAttribute('data-filter');
                    const galleryItems = document.querySelectorAll('.galeri-item');
                    
                    galleryItems.forEach(item => {
                        if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
                            item.style.display = 'flex';
                        } else {
                            item.style.display = 'none';
                        }
                    });
                });
            });

            // Initialize maps
            setTimeout(initFooterMap, 1000);
            setTimeout(initFooterMapMobile, 1000);
            
            // Reinitialize mobile map when accordion is opened
            const accordionButtons = document.querySelectorAll('.footer-accordion .accordion-button');
            accordionButtons.forEach(button => {
                button.addEventListener('click', function() {
                    setTimeout(() => {
                        if (mapMobile) {
                            mapMobile.invalidateSize();
                        } else {
                            initFooterMapMobile();
                        }
                    }, 400);
                });
            });
        });

        // Resize handler
        window.addEventListener('resize', function() {
            setTimeout(() => {
                if (mapMobile) mapMobile.invalidateSize();
            }, 300);
        });
    </script>
</body>
</html>