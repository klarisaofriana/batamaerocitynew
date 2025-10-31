<?php
// Include file koneksi database
require_once 'koneksi.php';

// PERBAIKAN 1: Ambil semua data fasilitas (aktif dan non-aktif)
try {
    $sql = "SELECT id, name, description, image_path, link FROM facilities ORDER BY created_at DESC";
    $result = dbQuery($sql);
    
    $facilities = array();
    if ($result && !is_array($result)) { // Jika bukan array error
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $facilities[] = $row;
            }
        }
    }
} catch (Exception $e) {
    $facilities = array();
    error_log("Error fetching facilities: " . $e->getMessage());
}

// PERBAIKAN 2: Ambil semua data lokasi (aktif dan non-aktif) - MASJID DITAMPILKAN
try {
    $locations_sql = "SELECT * FROM locations 
                      WHERE category NOT IN ('Pengadilan', 'SPBU', 'Pelabuhan Laut', 'Lapangan Golf', 'Pos Polisi', 'Kantor Polisi', 'Gereja')
                      ORDER BY created_at DESC";
    $locations_result = dbQuery($locations_sql);
    
    $locations = array();
    if ($locations_result && !is_array($locations_result)) {
        if ($locations_result->num_rows > 0) {
            while($row = $locations_result->fetch_assoc()) {
                $locations[] = $row;
            }
        }
    }
} catch (Exception $e) {
    $locations = array();
    error_log("Error fetching locations: " . $e->getMessage());
}

// PERBAIKAN 3: Ambil semua data video (aktif dan non-aktif)
try {
    $videos_sql = "SELECT * FROM videos ORDER BY created_at DESC";
    $videos_result = dbQuery($videos_sql);
    
    $videos = array();
    if ($videos_result && !is_array($videos_result)) {
        if ($videos_result->num_rows > 0) {
            while($row = $videos_result->fetch_assoc()) {
                $videos[] = $row;
            }
        }
    }
} catch (Exception $e) {
    $videos = array();
    error_log("Error fetching videos: " . $e->getMessage());
}

// Tidak perlu $conn->close() karena sudah dihandle oleh class Database
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Beranda - Batam Aerocity</title>
    <link rel="icon" href="images/logo_BA.jpeg" type="image/jpeg" />

    <!-- External CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet" />
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css" />

    <style>
        /* ===== VARIABLES ===== */
        :root {
            --primary-color: #1c5daa;
            --secondary-color: #f8a01c;
            --light-color: #f0f7ff;
            --dark-color: #333;
            --font-family-primary: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            --font-family-heading: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        /* ===== BASE STYLES ===== */
        body {
            font-family: var(--font-family-primary);
            background-color: #f9f9f9;
            line-height: 1.6;
            color: var(--dark-color);
            overflow-x: hidden;
        }

        /* ===== NAVBAR STYLES ===== */
        .navbar {
            background: var(--primary-color) !important;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 12px 0;
            z-index: 1030;
            transition: var(--transition);
        }

        .navbar-brand img {
            border-radius: 4px;
            height: 50px;
            transition: var(--transition);
        }

        .navbar-brand img:hover {
            transform: scale(1.05);
        }

        .nav-link {
            font-weight: 500;
            transition: var(--transition);
            position: relative;
            color: white !important;
            padding: 8px 15px !important;
            border-radius: var(--border-radius);
            margin: 0 2px;
        }

        .nav-link:hover,
        .nav-link.active {
            color: var(--secondary-color) !important;
            transform: translateY(-2px);
            background-color: rgba(255, 255, 255, 0.1);
        }

        .nav-link.active::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 3px;
            background-color: var(--secondary-color);
        }

        /* Dropdown styling */
        .dropdown-menu {
            background-color: white;
            border: 1px solid var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-radius: var(--border-radius);
            padding: 10px;
            margin-top: 8px;
            z-index: 1050;
        }

        .dropdown-item {
            color: var(--dark-color) !important;
            transition: var(--transition);
            border-radius: 6px;
            padding: 8px 12px;
            font-weight: 500;
        }

        .dropdown-item:hover {
            background-color: var(--secondary-color) !important;
            color: var(--primary-color) !important;
            transform: translateX(5px);
        }

        .btn-outline-light {
            background-color: white;
            color: var(--primary-color);
            border-radius: 30px;
            padding: 8px 20px;
            font-weight: 600;
            transition: var(--transition);
            border: 2px solid transparent;
        }

        .btn-outline-light:hover {
            background-color: var(--secondary-color) !important;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-color: white;
            color: var(--primary-color) !important;
        }

        /* ===== HERO SECTION ===== */
        .hero-section {
            position: relative;
            overflow: hidden;
        }

        .carousel-item {
            height: 75vh;
            min-height: 550px;
            position: relative;
        }

        .carousel-item img {
            object-fit: cover;
            width: 100%;
            height: 100%;
        }

        /* ===== CONTENT SECTIONS ===== */
        .section-container {
            padding: 20px 0;
        }

        .section-title {
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            position: relative;
            padding-bottom: 15px;
            font-weight: 700;
        }

        .section-title::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 70px;
            height: 4px;
            background-color: var(--secondary-color);
            border-radius: 2px;
        }

        .responsive-heading {
            font-size: 2.5rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            font-weight: 700;
        }

        .responsive-text {
            font-size: 1.1rem;
            line-height: 1.8;
            text-align: justify;
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        /* ===== HIGHLIGHT BOX ===== */
        .highlight-box {
            background: linear-gradient(135deg, rgba(28, 93, 170, 0.1) 0%, rgba(248, 160, 28, 0.05) 100%);
            border-left: 4px solid var(--secondary-color);
            padding: 20px;
            margin: 20px 0;
            border-radius: 0 var(--border-radius) var(--border-radius) 0;
        }

        /* ===== PERBAIKAN FASILITAS SECTION - JARAK DIPERKECIL ===== */
        .fasilitas-section {
            background-color: var(--light-color);
            padding: 20px 0 10px 0;
        }

        .fasilitas-section .section-title {
            margin-bottom: 10px;
        }

        .fasilitas-section .text-muted {
            margin-bottom: 10px;
        }

        .fasilitas-card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
            height: 100%;
            background-color: white;
            display: flex;
            flex-direction: column;
            margin-bottom: 10px;
        }

        .fasilitas-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        /* Container gambar lebih besar */
        .fasilitas-card .card-img-container {
            height: 220px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .fasilitas-card .card-img-top {
            height: 100%;
            width: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .fasilitas-card:hover .card-img-top {
            transform: scale(1.08);
        }

        /* Card body lebih besar */
        .fasilitas-card .card-body {
            padding: 20px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .fasilitas-card .card-title {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 1.3rem;
            margin-bottom: 10px;
            line-height: 1.4;
            height: auto;
            overflow: visible;
            display: block;
        }

        .fasilitas-card .card-text {
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 15px;
            flex-grow: 1;
            display: block;
            overflow: visible;
            font-size: 1rem;
        }

        /* PERBAIKAN: Button di sebelah kanan dan lebih estetik */
        .fasilitas-card .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: var(--transition);
            width: auto;
            margin-top: auto;
            align-self: flex-end;
            font-size: 0.95rem;
            min-width: 120px;
        }

        .fasilitas-card .btn-primary:hover {
            background-color: #154a8a;
            border-color: #154a8a;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(28, 93, 170, 0.4);
        }

        /* Carousel spacing lebih besar */
        #facilitiesCarousel .carousel-inner {
            padding: 5px 0;
        }

        #facilitiesCarousel .carousel-item {
            padding: 0 10px;
            transition: transform 0.6s ease-in-out;
        }

        #facilitiesCarousel .row.g-3 {
            --bs-gutter-x: 1rem;
            --bs-gutter-y: 1rem;
        }

        /* ===== MAP SECTION ===== */
        .map-container {
            position: relative;
            width: 100%;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 10px;
            background: #f8f9fa;
            height: 600px;
        }

        #map {
            height: 100%;
            width: 100%;
            position: relative;
            z-index: 1;
        }

        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.95);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            border-radius: var(--border-radius);
        }

        .loading-overlay .spinner-border {
            width: 3rem;
            height: 3rem;
        }

        /* Fix untuk tampilan peta yang terpecah */
        .leaflet-container {
            background: #f8f9fa !important;
            font-family: var(--font-family-primary) !important;
            height: 100% !important;
            width: 100% !important;
        }

        /* Koordinat putih di popup peta */
        .leaflet-popup-content-wrapper {
            background: var(--primary-color);
            color: white;
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        }

        .leaflet-popup-content {
            font-family: var(--font-family-primary);
            font-size: 0.9rem;
            margin: 12px 15px;
            color: white !important;
        }

        .leaflet-popup-content * {
            color: white !important;
        }

        .leaflet-popup-tip {
            background: var(--primary-color);
        }

        .leaflet-tile {
            filter: none !important;
            -webkit-filter: none !important;
        }

        .leaflet-control-container {
            font-family: var(--font-family-primary) !important;
        }

        /* ===== VIDEO SECTION ===== */
        .video-section {
            background-color: var(--light-color);
            padding: 30px 0 15px 0;
        }

        .video-section .section-title {
            margin-bottom: 10px;
        }

        .video-section .text-muted {
            margin-bottom: 15px;
        }

        .video-section .btn-primary {
            background-color: var(--primary-color) !important;
            border-color: var(--primary-color) !important;
            border-radius: 30px;
            padding: 10px 25px;
            font-weight: 600;
            transition: var(--transition);
        }

        .video-section .btn-primary:hover {
            background-color: #154a8a !important;
            border-color: #154a8a !important;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .video-card {
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: var(--transition);
            height: 100%;
            margin-bottom: 10px;
        }

        .video-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .video-thumbnail {
            position: relative;
            height: 200px;
            overflow: hidden;
        }

        .video-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .video-card:hover .video-thumbnail img {
            transform: scale(1.08);
        }

        .play-button {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 50px;
            height: 50px;
            background: rgba(28, 93, 170, 0.9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            transition: var(--transition);
            cursor: pointer;
        }

        .video-card:hover .play-button {
            background: var(--primary-color);
            transform: translate(-50%, -50%) scale(1.1);
        }

                /* Style untuk layout 6 kolom video */
        .col-lg-2 .video-card {
            margin-bottom: 15px;
            border: 1px solid #e9ecef;
            transition: all 0.3s ease;
        }
        
        .col-lg-2 .video-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        }
        
        .col-lg-2 .video-thumbnail {
            height: 120px;
            overflow: hidden;
        }
        
        .col-lg-2 .video-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .col-lg-2 .video-card:hover .video-thumbnail img {
            transform: scale(1.05);
        }
        
        .col-lg-2 .card-title {
            font-size: 0.85rem;
            line-height: 1.3;
            margin-bottom: 8px;
            height: 2.2rem;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            /* Tambahkan property standar untuk compatibility */
            display: -moz-box;
            -moz-line-clamp: 2;
            display: box;
            line-clamp: 2;
            box-orient: vertical;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .col-lg-2 .play-button {
            width: 35px;
            height: 35px;
            font-size: 0.9rem;
            background: rgba(28, 93, 170, 0.9);
        }
        
        .col-lg-2 .play-button:hover {
            background: var(--primary-color);
            transform: translate(-50%, -50%) scale(1.1);
        }
        
        /* Responsive adjustments */
        @media (max-width: 1200px) {
            .col-lg-2 .video-thumbnail {
                height: 110px;
            }
        }
        
        @media (max-width: 992px) {
            .col-lg-2 .video-thumbnail {
                height: 130px;
            }
            
            .col-lg-2 .card-title {
                font-size: 0.8rem;
            }
        }
        
        @media (max-width: 768px) {
            .col-lg-2 .video-thumbnail {
                height: 150px;
            }
        }
        
        @media (max-width: 576px) {
            .col-lg-2 .video-thumbnail {
                height: 120px;
            }
        }

      /* ===== PERBAIKAN WEATHER SECTION ===== */
        .weather-section {
            background-color: transparent;
            padding: 60px 0 100px 0;
        }

        .weather-title-container {
            margin-bottom: 25px;
        }

        .weather-title {
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 15px;
            position: relative;
            padding-bottom: 15px;
            font-weight: 700;
        }

        .weather-title::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 70px;
            height: 4px;
            background-color: var(--secondary-color);
            border-radius: 2px;
        }

        .weather-table {
            width: 100%;
            border-collapse: collapse;
            margin: 0 auto;
            background: transparent;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border-radius: var(--border-radius);
            overflow: hidden;
        }

        .weather-table th {
            background-color: var(--primary-color);
            color: white;
            font-weight: 600;
            padding: 15px 10px;
            text-align: center;
        }

        .weather-table td {
            padding: 15px 10px;
            text-align: center;
            border-bottom: 1px solid #e9ecef;
            background: white;
        }

        .weather-table tr:last-child td {
            border-bottom: none;
        }

        .weather-table tr:hover td {
            background-color: rgba(28, 93, 170, 0.05);
        }

        .weather-icon-cell {
            font-size: 1.8rem;
        }

        .weather-date {
            font-weight: 600;
            color: var(--primary-color) !important;
            background-color: #e9f0f8 !important;
        }

        .weather-info-cell {
            background-color: #e9f0f8 !important;
            font-weight: 600;
            text-align: left;
            padding-left: 20px;
        }

        .weather-temp {
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--primary-color);
        }

        .weather-detail {
            font-size: 0.9rem;
            color: #6c757d;
        }

        .weather-detail i {
            width: 20px;
            color: var(--primary-color);
            margin-right: 5px;
        }

        .weather-loading {
            text-align: center;
            padding: 40px;
        }

        /* ===== LEGENDA STYLES - TAMBAHKAN MASJID ===== */
        .map-legend {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-top: 10px;
            border: 1px solid #e9ecef;
        }

        .map-legend h6 {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 12px;
            font-size: 1.1rem;
            border-bottom: 2px solid var(--secondary-color);
            padding-bottom: 6px;
        }

        .legend-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 8px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            margin-bottom: 4px;
            padding: 3px 0;
        }

        /* Legend dengan icon gambar */
        .legend-icon {
            width: 22px;
            height: 22px;
            border-radius: 4px;
            margin-right: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            color: white;
            font-weight: bold;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
            flex-shrink: 0;
        }

        .legend-label {
            font-size: 0.8rem;
            color: var(--dark-color);
            font-weight: 500;
            line-height: 1.2;
        }

        /* Styling untuk Legenda RIB */
        .legend-icon-rib {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            margin-right: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: bold;
            color: white;
            border: 2px solid white;
            box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            flex-shrink: 0;
            background: #ffd700; /* Warna kuning solid */
        }

        /* Tombol Buka Legenda */
        .btn-warning {
            background: #ffd700; /* Warna kuning solid */
            border: none;
            color: #333;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }

        .btn-warning:hover {
            background: #ffed4e; /* Warna kuning lebih terang saat hover */
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 215, 0, 0.4);
            color: #333;
        }

        /* Modal Header Warning */
        .modal-header.bg-warning {
            background: #ffd700 !important; /* Warna kuning solid */
            color: #333;
        }

        /* Warna legenda - TAMBAHKAN MASJID */
        .legend-rumah-makan { background-color: #e74c3c; }
        .legend-bandara { background-color: #3498db; }
        .legend-bank { background-color: #d35400; }
        .legend-busway { background-color: #16a085; }
        .legend-masjid { background-color: #27ae60; } /* WARNA HIJAU UNTUK MASJID */
        .legend-industri { background-color: #8e44ad; }
        .legend-hotel { background-color: #e67e22; }
        .legend-rs { background-color: #e91e63; }
        .legend-gedung { background-color: #2c3e50; }
        .legend-default { background-color: #95a5a6; }

        /* ===== CUSTOM MAP ICONS ===== */
        .custom-marker-icon {
            background: white;
            border: 3px solid;
            border-radius: 50%;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(0,0,0,0.3);
            transition: all 0.3s ease;
        }

        .custom-marker-icon:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.4);
        }

        /* ===== PERBAIKAN LEGENDA RIB FILTER STYLES ===== */
        .rib-filter-container {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 15px;
            border: 1px solid #e9ecef;
        }

        .rib-filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
        }

        .rib-filter-header h6 {
            color: var(--primary-color);
            font-weight: 700;
            margin: 0;
            font-size: 1.1rem;
        }

        .rib-filter-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        /* PERBAIKAN: Search Box dengan placeholder yang jelas */
        .rib-search-box {
            position: relative;
            flex: 1;
            max-width: 300px;
        }

        .rib-search-box input {
            width: 100%;
            padding: 8px 35px 8px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            background-color: #f8f9fa;
        }

        .rib-search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(28, 93, 170, 0.1);
            background-color: white;
        }

        .rib-search-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            transition: color 0.3s ease;
        }

        .rib-search-box input:focus + i {
            color: var(--primary-color);
        }

        /* Style untuk placeholder yang lebih jelas */
        .rib-search-box input::placeholder {
            color: #999;
            font-size: 0.85rem;
        }

        /* PERBAIKAN: Hapus tombol filter aktif/non-aktif */
        .rib-filter-buttons {
            display: none; /* SEMBUNYIKAN TOMBOL FILTER */
        }

        .rib-legend-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 8px;
            max-height: 0;
            overflow: hidden;
            padding: 0;
            transition: all 0.3s ease;
            opacity: 0;
            visibility: hidden;
        }

        /* PERBAIKAN: Tampilkan data ketika search box aktif */
        .rib-search-box.active + .rib-legend-grid,
        .rib-legend-grid.show {
            max-height: 300px;
            padding: 10px;
            opacity: 1;
            visibility: visible;
            overflow-y: auto;
        }

        .rib-legend-item {
            display: flex;
            align-items: center;
            padding: 8px 10px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid transparent;
            background-color: #f8f9fa;
        }

        .rib-legend-item:hover {
            background: #e9ecef;
            transform: translateY(-1px);
        }

        .rib-legend-item.active {
            background: rgba(28, 93, 170, 0.1);
            border-color: var(--primary-color);
        }

        .rib-legend-item.hidden {
            opacity: 0.5;
            background-color: #f8f9fa;
        }

        .rib-legend-icon {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #ffd700;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            color: #333;
            margin-right: 10px;
            flex-shrink: 0;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .rib-legend-label {
            font-size: 0.85rem;
            color: var(--dark-color);
            font-weight: 500;
            flex: 1;
        }

        /* PERBAIKAN: Hapus badge count yang menampilkan "Aktif/Non-Aktif" */
        .rib-legend-count {
            display: none; /* Sembunyikan badge count */
        }

        /* Style untuk pesan ketika tidak ada hasil pencarian */
        .rib-no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 30px 20px;
            color: #6c757d;
            font-style: italic;
            background-color: #f8f9fa;
            border-radius: 6px;
        }

        .rib-no-results i {
            font-size: 2rem;
            margin-bottom: 10px;
            display: block;
        }

        /* ===== MODAL STYLES ===== */
        .iklan-modal .modal-content {
            border-radius: var(--border-radius);
            overflow: hidden;
            border: none;
        }

        .iklan-close {
            position: absolute;
            top: 15px;
            right: 15px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background-color: rgba(0, 0, 0, 0.5);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            z-index: 10;
            transition: var(--transition);
        }

        .iklan-close:hover {
            background-color: rgba(0, 0, 0, 0.7);
            transform: rotate(90deg);
        }

        /* Video Modal Styles */
        .video-modal .modal-content {
            border-radius: 12px;
            overflow: hidden;
        }
        .video-modal .modal-header {
            background: var(--primary-color);
            color: white;
            border-bottom: none;
        }
        .video-modal .modal-body {
            padding: 0;
        }

        /* ===== PERBAIKAN FOOTER STYLES ===== */
        .footer-desktop, .footer-mobile {
            background: linear-gradient(135deg, var(--primary-color) 0%, #0d4a8a 100%);
            position: relative;
        }

        .footer-info-section {
            margin-bottom: 12px;
        }

        .footer-logo {
            max-width: 160px;
            margin-bottom: 10px;
        }

        .footer-description {
            font-size: 0.85rem;
            line-height: 1.5;
            margin-bottom: 10px;
            opacity: 0.9;
        }

        /* PERBAIKAN: Hilangkan text-white dan active styling */
        .social-icons {
            display: flex;
            gap: 8px;
        }

        .social-icons a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            transition: var(--transition);
            text-decoration: none;
            color: white;
        }

        .social-icons a:hover {
            background: var(--secondary-color);
            transform: translateY(-2px);
            color: white;
        }

        /* PERBAIKAN: Hilangkan bullet points dan styling kuning */
        .footer-links {
            list-style: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }

        .footer-links li {
            margin-bottom: 5px;
        }

        .footer-links a {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: var(--transition);
            font-size: 0.85rem;
            display: block;
            padding: 2px 0;
        }

        .footer-links a:hover {
            color: var(--secondary-color);
            padding-left: 3px;
        }

        .footer-copyright {
            text-align: center;
            padding-top: 12px;
            margin-top: 15px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.8rem;
            opacity: 0.8;
        }

        /* PERBAIKAN FOOTER MAP */
        .mini-map {
            margin-top: 8px;
        }

        #footer-map,
        #footer-map-mobile {
            height: 140px;
            border-radius: var(--border-radius);
            overflow: hidden;
            margin-bottom: 6px;
            border: 2px solid var(--secondary-color);
        }

        .map-link {
            display: inline-block;
            margin-top: 6px;
            color: var(--secondary-color) !important;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.8rem;
        }

        .map-link:hover {
            color: #ffffff !important;
            transform: translateX(3px);
        }

        /* PERBAIKAN: Kantor Pusat text tidak turun */
        .kantor-pusat-text {
            line-height: 1.4;
            margin-bottom: 8px;
            font-size: 0.85rem;
        }

        /* Footer Accordion for Mobile */
        .footer-accordion .accordion-item {
            background: transparent;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 6px;
        }

        .footer-accordion .accordion-button {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            padding: 12px 15px;
        }

        .footer-accordion .accordion-button:not(.collapsed) {
            background: var(--secondary-color);
            color: var(--primary-color);
        }

        .footer-accordion .accordion-body {
            background: rgba(255, 255, 255, 0.05);
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.85rem;
            padding: 12px 15px;
        }

        /* ===== ANIMATIONS ===== */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fadeIn {
            animation: fadeIn 0.8s ease forwards;
        }

        /* ===== RESPONSIVE STYLES ===== */
        @media (max-width: 1200px) {
            .carousel-item {
                height: 65vh;
            }
            
            .legend-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }
            
            .rib-legend-grid {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            }
        }

        @media (max-width: 992px) {
            .responsive-heading,
            .section-title,
            .weather-title {
                font-size: 1.8rem;
            }

            .carousel-item {
                height: 55vh;
            }
            
            .section-container {
                padding: 15px 0;
            }
            
            .fasilitas-section,
            .video-section {
                padding: 15px 0;
            }
            
            .legend-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 6px;
            }
            
            .legend-item {
                margin-bottom: 3px;
            }
            
            .legend-icon {
                width: 20px;
                height: 20px;
                font-size: 9px;
                margin-right: 6px;
            }
            
            .legend-label {
                font-size: 0.75rem;
            }

            .weather-section {
                padding: 30px 0 60px 0;
            }

            .legend-icon-rib {
                width: 28px;
                height: 28px;
                font-size: 12px;
                margin-right: 8px;
            }
            
            .btn-warning {
                padding: 10px 20px;
                font-size: 0.9rem;
            }
            
            .rib-filter-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .rib-filter-controls {
                width: 100%;
                justify-content: space-between;
            }
            
            .rib-search-box {
                max-width: 200px;
            }
            
            .rib-legend-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .carousel-item {
                height: 45vh;
                min-height: 350px;
            }

            .responsive-heading,
            .weather-title {
                font-size: 1.6rem;
            }

            .section-title {
                font-size: 1.6rem;
            }

            .responsive-text {
                font-size: 1rem;
                text-align: left;
            }

            #map {
                height: 450px;
            }

            .weather-table {
                min-width: 700px;
            }

            .weather-table th,
            .weather-table td {
                padding: 10px 5px;
            }

            .weather-section {
                padding: 25px 0 50px 0;
            }
            
            .section-container {
                padding: 10px 0;
            }
            
            .fasilitas-section,
            .video-section {
                padding: 10px 0;
            }
            
            .fasilitas-card .card-body {
                padding: 15px;
            }
            
            .legend-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .footer-mobile {
                display: block;
            }
            
            .footer-desktop {
                display: none;
            }
            
            .rib-filter-controls {
                flex-direction: column;
                gap: 10px;
            }
            
            .rib-search-box {
                max-width: 100%;
            }
        }

        @media (max-width: 576px) {
            .carousel-item {
                height: 40vh;
                min-height: 300px;
            }

            .section-container {
                padding: 8px 0;
            }
            
            .fasilitas-section,
            .video-section {
                padding: 8px 0;
            }
            
            .weather-section {
                padding: 20px 0 40px 0;
            }
            
            .responsive-heading {
                font-size: 1.5rem;
            }
            
            .highlight-box {
                padding: 15px;
                margin: 12px 0;
            }
            
            .fasilitas-card .card-img-container {
                height: 160px;
            }
            
            #map {
                height: 350px;
            }
            
            .map-legend {
                padding: 12px;
            }
            
            .legend-grid {
                grid-template-columns: 1fr;
                gap: 4px;
            }
            
            .legend-item {
                margin-bottom: 2px;
            }

            .footer-logo {
                max-width: 140px;
            }
            
            .rib-legend-icon {
                width: 24px;
                height: 24px;
                font-size: 10px;
                margin-right: 8px;
            }
            
            .rib-legend-label {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img
                    src="images/logo_BA.png"
                    alt="Logo Batam Aerocity"
                    class="logo-img"
                />
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav"
                aria-controls="navbarNav"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a
                            class="nav-link dropdown-toggle"
                            href="#"
                            id="tentangDropdown"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            Tentang Kami
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="tentangDropdown">
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="tentang_kami/latar_belakang.html"
                                    >Latar Belakang</a
                                >
                            </li>
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="tentang_kami/tugas_fungsi.html"
                                    >Tugas dan Fungsi</a
                                >
                            </li>
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="tentang_kami/struktur_organisasi.html"
                                    >Struktur Organisasi</a
                                >
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a
                            class="nav-link dropdown-toggle"
                            href="#"
                            id="layananDropdown"
                            role="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            Layanan
                        </a>
                        <ul class="dropdown-menu" aria-labelledby="layananDropdown">
                            <li>
                                <a class="dropdown-item" href="layanan/layanan_kami.php"
                                    >Layanan Kami</a
                                >
                            </li>
                            <li>
                                <a class="dropdown-item" href="layanan/kemitraan.html"
                                    >Kemitraan</a
                                >
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="galeri.php">Galeri</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="kontak.html">Kontak</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Modal Iklan -->
    <div class="modal fade iklan-modal" id="iklanModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <span class="iklan-close" data-bs-dismiss="modal" aria-label="Close">&times;</span>
                <img src="images/iklan_BA.jpg" class="img-fluid d-block mx-auto" alt="Iklan Batam Aerocity" />
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Hero Section -->
        <section class="hero-section">
            <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4000">
                <div class="carousel-indicators">
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active"></button>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1"></button>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2"></button>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="3"></button>
                    <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="4"></button>
                </div>

                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <img src="images/masjid_tanjak.jpeg" class="d-block w-100" alt="Masjid Tanjak" />
                    </div>
                    <div class="carousel-item">
                        <img src="images/vvip.jpeg" class="d-block w-100" alt="VVIP" />
                    </div>
                    <div class="carousel-item">
                        <img src="images/cargo.jpeg" class="d-block w-100" alt="Cargo" />
                    </div>
                    <div class="carousel-item">
                        <img src="images/terminal.jpeg" class="d-block w-100" alt="Terminal" />
                    </div>
                    <div class="carousel-item">
                        <img src="images/DPKB.jpeg" class="d-block w-100" alt="DPKB" />
                    </div>
                </div>

                <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </section>

        <!-- Konten Utama -->
        <div class="container section-container animate-fadeIn">
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <h2 class="fw-bold responsive-heading">Batam Aerocity</h2>
                    
                    <div class="highlight-box">
                        <p class="mb-0">
                            Pusat pertumbuhan ekonomi terpadu yang memanfaatkan lokasi strategis Bandara Hang Nadim 
                            untuk mengembangkan kawasan logistik, industri, dan komersial yang terintegrasi.
                        </p>
                    </div>

                    <p class="responsive-text">
                        Merupakan sebuah pembangunan perekonomian yang memusatkan
                        aktivitasnya di area sekitar bandar udara. Dalam konsep yang
                        ditawarkan ini, investor dapat menggunakan transportasi udara dalam
                        melakukan pengiriman barang. Akses keluar masuk barang akan menjadi
                        semakin lancar dan cepat. Tentunya ini menjadi daya tarik tersendiri
                        bagi para investor yang bergerak di bidang logistik.
                    </p>
                    <p class="responsive-text">
                        Inovasi ini sejalan dengan penetapan Hang Nadim sebagai Kawasan
                        Ekonomi Khusus (KEK). Seperti halnya Pelabuhan Batu Ampar, Bandar
                        Udara Hang Nadim juga merupakan gerbang ke seluruh penjuru dunia.
                        Letaknya yang strategis dan didukung luas wilayahnya, menjadikan
                        Hang Nadim mudah untuk dimaksimalkan menjadi kawasan metropolitan.
                    </p>
                    <p class="responsive-text">
                        Dalam pengembangannya, aerocity akan lebih banyak berfokus kepada
                        logistik. Aerocity akan membidik juga bisnis e-commerce. Tentu ini
                        terintegrasi dengan program yang sudah digagas sebelumnya. Karena
                        Batam juga sudah memulai industri di bidang digital, adanya aerocity
                        logistik membuat sinergi antara perusahaan yang bergerak secara
                        digital dengan barang yang diperjualbelikannya.
                    </p>
                </div>
            </div>
        </div>

        <!-- Fasilitas Section -->
        <section id="fasilitas" class="fasilitas-section section-container">
            <div class="container">
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="section-title">Fasilitas Batam Aerocity</h2>
                        <p class="text-muted">Fasilitas lengkap untuk mendukung bisnis dan logistik Anda</p>
                    </div>
                </div>
                
                <div id="facilitiesCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="4000">
                    <div class="carousel-inner">
                        <?php if (!empty($facilities)): ?>
                            <?php 
                            $chunks = array_chunk($facilities, 3);
                            foreach($chunks as $index => $chunk): 
                            ?>
                            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                                <div class="row g-3">
                                    <?php foreach($chunk as $facility): ?>
                                    <div class="col-md-4">
                                        <div class="card h-100 fasilitas-card">
                                            <!-- Container gambar terpisah -->
                                            <div class="card-img-container">
                                                <?php 
                                                $image_path = $facility['image_path'];
                                                $found_image = !empty($image_path) && file_exists($image_path) ? $image_path : "images/placeholder.jpg";
                                                ?>
                                                
                                                <img src="<?php echo $found_image; ?>" 
                                                     class="card-img-top"
                                                     alt="<?php echo htmlspecialchars($facility['name']); ?>"
                                                     onerror="this.src='images/placeholder.jpg'">
                                            </div>
                                            
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo htmlspecialchars($facility['name']); ?></h5>
                                                <p class="card-text">
                                                    <?php echo htmlspecialchars($facility['description']); ?>
                                                </p>
                                                <div class="mt-auto d-flex justify-content-end">
                                                    <a href="<?php echo htmlspecialchars($facility['link']); ?>" 
                                                       target="_blank" 
                                                       class="btn btn-primary">
                                                        Selengkapnya
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="carousel-item active">
                                <div class="col-12 text-center py-4">
                                    <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Tidak ada fasilitas yang ditampilkan</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (count($facilities) > 3): ?>
                    <button class="carousel-control-prev" type="button" data-bs-target="#facilitiesCarousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Previous</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#facilitiesCarousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        <span class="visually-hidden">Next</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Peta Kawasan Section -->
        <section id="peta-kawasan" class="section-container">
            <div class="container">
                <h2 class="section-title">Peta Kawasan Bandara</h2>
                
                <div class="map-container">
                    <div class="loading-overlay" id="loadingOverlay">
                        <div class="text-center">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <p class="mt-2">Memuat peta dan data...</p>
                        </div>
                    </div>
                    
                    <div id="map"></div>
                </div>
                
                <!-- Container 1: Legenda Fasilitas Umum -->
                <div class="map-legend mb-4">
                    <h6>Legenda Fasilitas Umum</h6>
                    <div class="legend-grid">
                        <div class="legend-item">
                            <div class="legend-icon legend-rumah-makan">🍽️</div>
                            <span class="legend-label">Rumah Makan/Restoran</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-bandara">✈️</div>
                            <span class="legend-label">Bandara</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-bank">🏦</div>
                            <span class="legend-label">Bank</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-busway">🚌</div>
                            <span class="legend-label">Bus Way</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-masjid">🕌</div>
                            <span class="legend-label">Masjid</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-industri">🏭</div>
                            <span class="legend-label">Industri</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-hotel">🏨</div>
                            <span class="legend-label">Hotel</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-rs">🏥</div>
                            <span class="legend-label">Rumah Sakit</span>
                        </div>
                        <div class="legend-item">
                            <div class="legend-icon legend-gedung">🏢</div>
                            <span class="legend-label">Bangunan/Gedung/Kantor</span>
                        </div>
                    </div>
                </div>
            
                <!-- Filter Legenda RIB 
                <div class="rib-filter-container">
                    <div class="rib-filter-header">
                        <h6>Legenda RIB</h6>
                        <div class="rib-filter-controls">
                            <div class="rib-search-box">
                                <input type="text" id="ribSearch" placeholder="Ketik angka atau nama fasilitas RIB...">
                                <i class="bi bi-search"></i>
                            </div>
                          
                        </div>
                    </div>
                    <div class="rib-legend-grid" id="ribLegendGrid">
                    </div>
                </div>
                -->
            </div>
        </section>

              <!-- Video Section -->
        <section id="videos" class="video-section section-container">
            <div class="container">
                <div class="row mb-4">
                    <div class="col-12">
                        <h2 class="section-title">Video Batam Aerocity</h2>
                        <p class="text-muted">Jelajahi Batam Aerocity melalui video-video kami</p>
                    </div>
                </div>
                
                <div class="row g-3">
                    <?php if (empty($videos)): ?>
                        <div class="col-12 text-center">
                            <div class="py-4">
                                <i class="bi bi-play-btn display-1 text-muted"></i>
                                <p class="text-muted mt-3">Belum ada video yang tersedia.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach ($videos as $video): 
                            $is_local_video = ($video['video_type'] == 'local' || strpos($video['video_id'], 'uploads/video_files/') !== false);
                            
                            $thumbnail_src = $video['thumbnail'];
                            if (strpos($thumbnail_src, 'uploads/thumbnails/') !== false) {
                                if (file_exists('../' . $thumbnail_src)) {
                                    $thumbnail_src = '../' . $thumbnail_src;
                                } elseif (file_exists($thumbnail_src)) {
                                    $thumbnail_src = $thumbnail_src;
                                } else {
                                    $thumbnail_src = 'images/video-placeholder.jpg';
                                }
                            } elseif (empty($thumbnail_src)) {
                                $thumbnail_src = 'images/video-placeholder.jpg';
                            }
                            
                            $video_path = $video['video_id'];
                            $video_exists = false;
                            
                            if ($is_local_video) {
                                if (file_exists('../' . $video['video_id'])) {
                                    $video_path = '../' . $video['video_id'];
                                    $video_exists = true;
                                } elseif (file_exists($video['video_id'])) {
                                    $video_path = $video['video_id'];
                                    $video_exists = true;
                                } else {
                                    $video_exists = false;
                                }
                            }
                        ?>
                            <div class="col-6 col-md-4 col-lg-2">
                                <div class="card video-card h-100">
                                    <div class="video-thumbnail">
                                        <img src="<?php echo htmlspecialchars($thumbnail_src); ?>" 
                                             alt="<?php echo htmlspecialchars($video['title']); ?>"
                                             onerror="this.src='images/video-placeholder.jpg'">
                                        <div class="play-button"
                                             data-bs-toggle="modal" 
                                             data-bs-target="#videoModal"
                                             data-video-id="<?php echo htmlspecialchars($video['video_id']); ?>"
                                             data-video-title="<?php echo htmlspecialchars($video['title']); ?>"
                                             data-video-type="<?php echo $is_local_video ? 'Local' : 'YouTube'; ?>"
                                             data-video-path="<?php echo htmlspecialchars($video_path); ?>"
                                             data-video-exists="<?php echo $video_exists ? 'true' : 'false'; ?>"
                                             data-is-local="<?php echo $is_local_video ? 'true' : 'false'; ?>">
                                            <i class="bi bi-play-fill"></i>
                                        </div>
                                    </div>
                                    <div class="card-body p-2">
                                        <h6 class="card-title mb-1"><?php echo htmlspecialchars($video['title']); ?></h6>
                                        <small class="text-muted d-block">
                                            <i class="bi bi-calendar me-1"></i>
                                            <?php echo date('d M Y', strtotime($video['created_at'])); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Cuaca Section -->
<section class="weather-section">
    <div class="container">
        <div class="weather-title-container">
            <h2 class="weather-title">Prediksi Cuaca & Suhu Batam (7 Hari)</h2>
        </div>

        <div class="weather-loading" id="weatherLoading">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Memuat data cuaca...</span>
            </div>
            <p class="mt-3">Memuat data cuaca...</p>
        </div>

        <div id="weatherContainer" style="display: none">
            <div class="table-responsive">
                <table class="weather-table">
                    <thead>
                        <tr id="weatherTableHeader">
                            <th>Informasi</th>
                            <!-- Header tanggal akan diisi oleh JavaScript -->
                        </tr>
                    </thead>
                    <tbody id="weatherTableBody">
                        <!-- Data cuaca akan diisi oleh JavaScript -->
                    </tbody>
                </table>
            </div>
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
                        <img
                            src="images/aerocity_logo.png"
                            alt="Batam Aerocity"
                            class="footer-logo"
                        />
                        <p class="footer-description">
                            Direktorat Pengelolaan Kawasan Bandara merupakan salah satu unit usaha di bawah Anggota Kedeputian Bidang Pengelolaan Bandara, Pelabuhan, dan Lalu Lintas Barang, yang memiliki tupoksi melaksanakan perumusan, pengawasan pembangunan, pengendalian kerja sama, operasional aset kawasan dan pengawasan pengelolaan kawasan Bandar Udara Hang Nadim Batam.
                        </p>
                        <div class="social-icons mt-3">
                            <a
                                href="https://www.facebook.com/share/1B16ggstpr/?mibextid=wwXIfr"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="Facebook"
                            >
                                <i class="bi bi-facebook"></i>
                            </a>
                            <a
                                href="https://www.instagram.com/bpbatam?igsh=MWJwMzlkNzBhb3AzOQ=="
                                target="_blank"
                                rel="noopener noreferrer"
                                title="Instagram"
                            >
                                <i class="bi bi-instagram"></i>
                            </a>
                            <a
                                href="https://www.youtube.com/@BPBATAMBIFZA"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="YouTube"
                            >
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
                            <li>
                                <a href="tentang_kami/latar_belakang.html">Tentang Kami</a>
                            </li>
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
                        <p class="kantor-pusat-text">
                            <i class="bi bi-geo-alt"></i>  Jl. Hang Nadim No.01, Batu Besar, Batam
                        </p>
                        <div class="mini-map">
                            <div id="footer-map"></div>
                            <a
                                href="https://maps.google.com/?q=Bandara+Hang+Nadim,Batam"
                                class="map-link"
                                target="_blank"
                            >
                                <i class="bi bi-arrow-up-right-square me-1"></i> Lihat peta
                                lebih besar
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
                            <p>
                                <i class="bi bi-telephone-outbound"></i> +62 778 - 462 048
                            </p>
                            <p>
                                <i class="bi bi-envelope-paper"></i>
                                batamaerocity@bpbatam.go.id
                            </p>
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
                <img
                    src="images/aerocity_logo.png"
                    alt="Batam Aerocity"
                    class="footer-logo"
                />
                <p class="footer-description">
                   Direktorat Pengelolaan Kawasan Bandara merupakan salah satu unit usaha di bawah Anggota Kedeputian Bidang Pengelolaan Bandara, Pelabuhan, dan Lalu Lintas Barang, yang memiliki tupoksi melaksanakan perumusan, pengawasan pembangunan, pengendalian kerja sama, operasional aset kawasan dan pengawasan pengelolaan kawasan Bandar Udara Hang Nadim Batam.
                </p>
                <div class="social-icons">
                    <a
                        href="https://www.facebook.com/share/1B16ggstpr/?mibextid=wwXIfr"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Facebook"
                    >
                        <i class="bi bi-facebook"></i>
                    </a>
                    <a
                        href="https://www.instagram.com/bpbatam?igsh=MWJwMzlkNzBhb3AzOQ=="
                        target="_blank"
                        rel="noopener noreferrer"
                        title="Instagram"
                    >
                        <i class="bi bi-instagram"></i>
                    </a>
                    <a
                        href="https://www.youtube.com/@BPBATAMBIFZA"
                        target="_blank"
                        rel="noopener noreferrer"
                        title="YouTube"
                    >
                        <i class="bi bi-youtube"></i>
                    </a>
                </div>
            </div>

            <!-- Accordion untuk Mobile -->
            <div class="accordion footer-accordion" id="footerAccordion">
                <!-- Tautan Cepat -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button collapsed"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseOne"
                        >
                            Tautan Cepat
                        </button>
                    </h2>
                    <div
                        id="collapseOne"
                        class="accordion-collapse collapse"
                        data-bs-parent="#footerAccordion"
                    >
                        <div class="accordion-body">
                            <ul class="footer-links">
                                <li><a href="index.php">Beranda</a></li>
                                <li>
                                    <a href="tentang_kami/latar_belakang.html">Tentang Kami</a>
                                </li>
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
                        <button
                            class="accordion-button collapsed"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseTwo"
                        >
                            Kantor Pusat
                        </button>
                    </h2>
                    <div
                        id="collapseTwo"
                        class="accordion-collapse collapse"
                        data-bs-parent="#footerAccordion"
                    >
                        <div class="accordion-body">
                            <p class="kantor-pusat-text">
                                <i class="bi bi-geo-alt"></i> Jl. Hang Nadim No.01, Batu Besar, Batam
                            </p>
                            <div class="mini-map">
                                <div id="footer-map-mobile"></div>
                                <a
                                    href="https://maps.google.com/?q=Bandara+Hang+Nadim,Batam"
                                    class="map-link"
                                    target="_blank"
                                >
                                    <i class="bi bi-arrow-up-right-square me-1"></i> Lihat peta
                                    lebih besar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Jam Operasional & Layanan Cepat -->
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button
                            class="accordion-button collapsed"
                            type="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseThree"
                        >
                            Jam Operasional & Layanan
                        </button>
                    </h2>
                    <div
                        id="collapseThree"
                        class="accordion-collapse collapse"
                        data-bs-parent="#footerAccordion"
                    >
                        <div class="accordion-body">
                            <h6>JAM OPERASIONAL</h6>
                            <p><strong>Senin - Jumat</strong></p>
                            <p>07:30 - 16:30 WIB</p>
                            <p><strong>Sabtu - Minggu</strong></p>
                            <p>Tutup</p>

                            <h6 class="mt-3">LAYANAN CEPAT</h6>
                            <p>
                                <i class="bi bi-telephone-outbound"></i> +62 778 - 462 048
                            </p>
                            <p>
                                <i class="bi bi-envelope-paper"></i>
                                batamaerocity@bpbatam.go.id
                            </p>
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
        // ===== DATA LEGENDA RIB =====
        const ribData = [
            { id: 1, name: "Bangunan Perlengkapan", active: true },
            { id: 2, name: "Power House 1", active: true },
            { id: 3, name: "Rotary Wing Hangar", active: true },
            { id: 4, name: "Kantor Fasilitas dan Teknik Umum (Airside)", active: true },
            { id: 5, name: "Bangunan CIQ", active: true },
            { id: 6, name: "Kantor Perwakilan TNI-AU", active: true },
            { id: 7, name: "Kantor A2B", active: true },
            { id: 8, name: "Garasi A2B 1", active: true },
            { id: 9, name: "Terminal Penumpang 1", active: true },
            { id: 10, name: "Bangunan Jasa Boga", active: true },
            { id: 11, name: "Power House 3", active: true },
            { id: 12, name: "Bangunan PKPPK 1", active: true },
            { id: 13, name: "Bangunan PKPPK 2", active: true },
            { id: 14, name: "Taman Meteo", active: true },
            { id: 15, name: "Landing T", active: true },
            { id: 16, name: "Helipad", active: true },
            { id: 17, name: "Kantor BMKG", active: true },
            { id: 18, name: "Kantor LPPNPI 1", active: true },
            { id: 19, name: "ATC Tower 1", active: true },
            { id: 21, name: "Terminal Penumpang 2", active: true },
            { id: 22, name: "ATC Tower 2", active: true },
            { id: 23, name: "WTP 1", active: true },
            { id: 24, name: "Kantor Bangunan dan Air (Landside)", active: true },
            { id: 25, name: "Gedung Parkir & Area Komersial", active: true },
            { id: 26, name: "Parkir GSE", active: true },
            { id: 27, name: "CBD/TOD/Komersial non Aero", active: true },
            { id: 28, name: "MRO Area Extension", active: true },
            { id: 29, name: "Area TPSS dan IPAL/WWTP", active: true },
            { id: 30, name: "Transmitting Station", active: true },
            { id: 31, name: "LRT Station", active: true },
            { id: 32, name: "Term., Apron, Gudang Kargo Ext.", active: true },
            { id: 33, name: "Terminal VVIP", active: true },
            { id: 34, name: "Rumah Pompa 2", active: true },
            { id: 35, name: "Rumah Pompa 1", active: true },
            { id: 36, name: "Bangunan Reservoir 1", active: true },
            { id: 37, name: "Area Parkir Umum 1", active: true },
            { id: 38, name: "Area Sentral Fas, Utilitas", active: true },
            { id: 39, name: "DPPU", active: true },
            { id: 40, name: "Pengembangan Terminal Kargo", active: true },
            { id: 41, name: "Kantor LPPNPI 2", active: true },
            { id: 42, name: "Garasi A2B 2", active: true },
            { id: 43, name: "Substation 2", active: true },
            { id: 44, name: "Fuel Farm Access", active: true },
            { id: 45, name: "Service Access", active: true },
            { id: 46, name: "Hi Tech Industry Access 1", active: true },
            { id: 47, name: "Hi Tech Industry Access 2", active: true },
            { id: 48, name: "Bangunan Reservoir 2", active: true },
            { id: 49, name: "Stasiun LRT Bandara", active: true },
            { id: 50, name: "Substation 1", active: true },
            { id: 51, name: "Terminal Kargo", active: true },
            { id: 52, name: "Power House 2", active: true },
            { id: 53, name: "MRO Area (KEK BAT)", active: true },
            { id: 54, name: "DVOR", active: true },
            { id: 55, name: "Privat / General Aviation Area", active: true },
            { id: 56, name: "TOD / CBD Access", active: true },
            { id: 57, name: "WTP 2", active: true },
            { id: 58, name: "High Tech Industry Area", active: true },
            { id: 59, name: "Area Parkir Umum 2", active: true },
            { id: 60, name: "Warehouse Area", active: true },
            { id: 61, name: "Masjid", active: true },
            { id: 62, name: "Kantor BUBU", active: true },
            { id: 63, name: "DPPU Extension", active: true },
            { id: 64, name: "Bisnis Aero", active: true },
            { id: 65, name: "DPPU Support", active: true },
            { id: 66, name: "Terminal Penumpang 3", active: true },
            { id: 67, name: "PTB Connecting Tunnel", active: true },
            { id: 68, name: "Terminal 3 Access", active: true },
            { id: 69, name: "Terminal 1 & 2 / Main Access", active: true },
            { id: 70, name: "Antena Radar", active: true },
            { id: 71, name: "Cargo Terminal / Warehouse Access", active: true }
        ];

        // ===== FUNGSI LEGENDA RIB YANG DIPERBAIKI =====
        function initRibLegend() {
            const ribLegendGrid = document.getElementById('ribLegendGrid');
            const ribSearch = document.getElementById('ribSearch');
            
            if (!ribLegendGrid || !ribSearch) return;

            // Event listener untuk focus pada search box
            ribSearch.addEventListener('focus', function() {
                // Tampilkan data legenda RIB ketika search box di-focus
                ribLegendGrid.classList.add('show');
                
                // Jika belum ada data, render data
                if (ribLegendGrid.innerHTML === '') {
                    renderRibLegend();
                }
                
                // Tambah class active untuk styling
                this.parentElement.classList.add('active');
            });

            // Event listener untuk blur pada search box
            ribSearch.addEventListener('blur', function() {
                // Tunggu sebentar sebelum menyembunyikan untuk memungkinkan klik pada item
                setTimeout(() => {
                    // Sembunyikan data legenda RIB jika tidak ada input
                    if (this.value === '') {
                        ribLegendGrid.classList.remove('show');
                        this.parentElement.classList.remove('active');
                    }
                }, 200);
            });

            // PERBAIKAN: Event listener untuk input search - MENCARI ANGKA DAN TEKS
            let searchTimeout;
            ribSearch.addEventListener('input', function(e) {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    filterRibLegend(e.target.value);
                }, 300);
            });

            // Event listener untuk item legenda
            ribLegendGrid.addEventListener('click', function(e) {
                const legendItem = e.target.closest('.rib-legend-item');
                if (legendItem) {
                    const ribId = legendItem.getAttribute('data-rib-id');
                    toggleRibVisibility(ribId, legendItem);
                }
            });
        }

        function renderRibLegend() {
            const ribLegendGrid = document.getElementById('ribLegendGrid');
            
            // Render semua data - SEMUA DATA AKTIF
            ribLegendGrid.innerHTML = ribData.map(item => `
                <div class="rib-legend-item active" data-rib-id="${item.id}">
                    <div class="rib-legend-icon">${item.id}</div>
                    <span class="rib-legend-label">${item.name}</span>
                </div>
            `).join('');
        }

        function filterRibLegend(searchTerm) {
            const ribLegendGrid = document.getElementById('ribLegendGrid');
            
            if (searchTerm === '') {
                // Jika search kosong, tampilkan semua data
                renderRibLegend();
                return;
            }

            // PERBAIKAN: Cari berdasarkan angka (ID) dan teks (nama)
            const filteredData = ribData.filter(item => 
                item.name.toLowerCase().includes(searchTerm.toLowerCase()) || 
                item.id.toString().includes(searchTerm)
            );

            // Render hasil pencarian
            if (filteredData.length === 0) {
                ribLegendGrid.innerHTML = `
                    <div class="rib-no-results">
                        <i class="bi bi-search display-4 text-muted mb-2"></i>
                        <p>Tidak ada hasil yang ditemukan untuk "${searchTerm}"</p>
                        <small class="text-muted">Coba kata kunci lain atau angka ID</small>
                    </div>
                `;
            } else {
                ribLegendGrid.innerHTML = filteredData.map(item => `
                    <div class="rib-legend-item active" data-rib-id="${item.id}">
                        <div class="rib-legend-icon">${item.id}</div>
                        <span class="rib-legend-label">${item.name}</span>
                    </div>
                `).join('');
            }
        }

        function toggleRibVisibility(ribId, legendItem) {
            legendItem.classList.toggle('hidden');
            const isHidden = legendItem.classList.contains('hidden');
            
            // Update status in data
            const ribItem = ribData.find(item => item.id == ribId);
            if (ribItem) {
                ribItem.active = !isHidden;
            }
            
            // Here you would typically update the map markers as well
            console.log(`RIB ${ribId} visibility: ${isHidden ? 'hidden' : 'visible'}`);
        }

        // ===== VIDEO MODAL FUNCTIONALITY =====
        document.addEventListener('DOMContentLoaded', function() {
            const videoModal = document.getElementById('videoModal');
            const videoModalBody = document.querySelector('#videoModal .modal-body');
            const videoModalLabel = document.getElementById('videoModalLabel');
            
            if (videoModal) {
                videoModal.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const videoId = button.getAttribute('data-video-id');
                    const videoTitle = button.getAttribute('data-video-title');
                    const isLocal = button.getAttribute('data-is-local') === 'true';
                    const videoPath = button.getAttribute('data-video-path');
                    const videoExists = button.getAttribute('data-video-exists') === 'true';
                    
                    videoModalLabel.textContent = videoTitle;
                    
                    if (isLocal) {
                        if (!videoExists) {
                            videoModalBody.innerHTML = `
                                <div class="alert alert-danger text-center m-3">
                                    <i class="bi bi-exclamation-triangle display-4"></i>
                                    <h4 class="mt-3">File Video Tidak Ditemukan</h4>
                                    <p>File video tidak dapat diakses di server.</p>
                                </div>
                            `;
                            return;
                        }
                        
                        videoModalBody.innerHTML = `
                            <div class="ratio ratio-16x9">
                                <video controls autoplay style="width: 100%; height: 100%;">
                                    <source src="${videoPath}" type="video/mp4">
                                    <source src="${videoPath}" type="video/mov">
                                    <source src="${videoPath}" type="video/avi">
                                    Browser Anda tidak mendukung pemutaran video.
                                </video>
                            </div>
                        `;
                        
                        const videoElement = videoModalBody.querySelector('video');
                        if (videoElement) {
                            videoElement.addEventListener('error', function(e) {
                                console.error('Video loading error:', e);
                                videoModalBody.innerHTML = `
                                    <div class="alert alert-warning text-center m-3">
                                        <i class="bi bi-exclamation-triangle display-4 text-warning"></i>
                                        <h4 class="mt-3">Video Tidak Dapat Diputar</h4>
                                        <p>Format video tidak didukung browser. Silakan download video.</p>
                                        <div class="mt-3">
                                            <a href="${videoPath}" target="_blank" class="btn btn-primary">
                                                <i class="bi bi-download"></i> Download Video
                                            </a>
                                        </div>
                                    </div>
                                `;
                            });
                        }
                    } else {
                        videoModalBody.innerHTML = `
                            <div class="ratio ratio-16x9">
                                <iframe src="https://www.youtube.com/embed/${videoId}?autoplay=1" 
                                        frameborder="0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                        allowfullscreen></iframe>
                            </div>
                        `;
                    }
                });
                
                videoModal.addEventListener('hide.bs.modal', function() {
                    const videoElement = videoModalBody.querySelector('video');
                    const iframeElement = videoModalBody.querySelector('iframe');
                    
                    if (videoElement) {
                        videoElement.pause();
                        videoElement.currentTime = 0;
                    }
                    if (iframeElement) {
                        iframeElement.src = '';
                    }
                });
            }

            // INISIALISASI CAROUSEL DENGAN AUTO SLIDE
            const facilitiesCarousel = document.getElementById('facilitiesCarousel');
            if (facilitiesCarousel) {
                const carousel = new bootstrap.Carousel(facilitiesCarousel, {
                    interval: 2000,
                    wrap: true,
                    pause: false
                });
            }

            // INISIALISASI LEGENDA RIB YANG DIPERBAIKI
            initRibLegend();
        });

    // ===== WEATHER FUNCTIONS =====
        function getWeatherIcon(code) {
            const icons = {
                0: '<i class="fas fa-sun" style="color: #f39c12;"></i>',
                1: '<i class="fas fa-sun" style="color: #f39c12;"></i>',
                2: '<i class="fas fa-cloud-sun" style="color: #f1c40f;"></i>',
                3: '<i class="fas fa-cloud-sun" style="color: #f1c40f;"></i>',
                45: '<i class="fas fa-smog" style="color: #7f8c8d;"></i>',
                48: '<i class="fas fa-smog" style="color: #7f8c8d;"></i>',
                51: '<i class="fas fa-cloud-rain" style="color: #3498db;"></i>',
                67: '<i class="fas fa-cloud-rain" style="color: #3498db;"></i>',
                71: '<i class="fas fa-snowflake" style="color: #00b4d8;"></i>',
                77: '<i class="fas fa-snowflake" style="color: #00b4d8;"></i>',
                80: '<i class="fas fa-cloud-showers-heavy" style="color: #2980b9;"></i>',
                86: '<i class="fas fa-cloud-showers-heavy" style="color: #2980b9;"></i>',
                95: '<i class="fas fa-bolt" style="color: #9b59b6;"></i>',
                99: '<i class="fas fa-bolt" style="color: #9b59b6;"></i>'
            };
            return icons[code] || '<i class="fas fa-cloud-sun" style="color: #f1c40f;"></i>';
        }

        function getWeatherText(code) {
            const texts = {
                0: "Cerah", 1: "Cerah",
                2: "Berawan", 3: "Berawan",
                45: "Berkabut", 48: "Berkabut",
                51: "Hujan", 67: "Hujan",
                71: "Salju", 77: "Salju",
                80: "Hujan Deras", 86: "Hujan Deras",
                95: "Badai Petir", 99: "Badai Petir"
            };
            return texts[code] || "Berawan";
        }

        function loadWeatherData() {
            const weatherContainer = document.getElementById("weatherContainer");
            const weatherLoading = document.getElementById("weatherLoading");
           const lat = 1.1211;
const lon = 104.1191;
            const apiUrl = `https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lon}&daily=weathercode,temperature_2m_max,temperature_2m_min,precipitation_sum,windspeed_10m_max,relative_humidity_2m_max&timezone=Asia%2FBangkok`;

            fetch(apiUrl)
                .then(response => response.ok ? response.json() : Promise.reject())
                .then(data => {
                    weatherLoading.style.display = "none";
                    weatherContainer.style.display = "block";
                    renderWeatherData(data.daily);
                })
                .catch(error => {
                    console.error("Error fetching weather data:", error);
                    weatherLoading.style.display = "none";
                    weatherContainer.style.display = "block";
                    renderFallbackWeatherData();
                });
        }

        function renderWeatherData(daily) {
            const weatherTableHeader = document.getElementById("weatherTableHeader");
            const weatherTableBody = document.getElementById("weatherTableBody");

            let headerHTML = "<th>Informasi</th>";
            let conditionHTML = '<td class="weather-info-cell">Kondisi</td>';
            let tempHTML = '<td class="weather-info-cell">Suhu (°C)</td>';
            let humidityHTML = '<td class="weather-info-cell">Kelembaban</td>';
            let windHTML = '<td class="weather-info-cell">Angin (km/jam)</td>';
            let rainHTML = '<td class="weather-info-cell">Curah Hujan (mm)</td>';

            for (let i = 0; i < daily.time.length; i++) {
                const date = new Date(daily.time[i]);
                const dateFormatted = date.toLocaleDateString("id-ID", {
                    weekday: "short",
                    day: "numeric",
                    month: "short",
                });

                headerHTML += `<th class="weather-date">${dateFormatted}</th>`;
                conditionHTML += `<td class="weather-icon-cell">${getWeatherIcon(daily.weathercode[i])}<br>
                                        <span class="weather-detail">${getWeatherText(daily.weathercode[i])}</span></td>`;
                tempHTML += `<td class="weather-temp">${Math.round(daily.temperature_2m_max[i])}°<br>
                               <span class="weather-detail">Min: ${Math.round(daily.temperature_2m_min[i])}°</span></td>`;
                humidityHTML += `<td><div class="weather-detail">
                                       <i class="fas fa-tint"></i>
                                       <span>${Math.round(daily.relative_humidity_2m_max[i])}%</span></div></td>`;
                windHTML += `<td><div class="weather-detail">
                                   <i class="fas fa-wind"></i>
                                   <span>${Math.round(daily.windspeed_10m_max[i])}</span></div></td>`;
                rainHTML += `<td><div class="weather-detail">
                                   <i class="fas fa-cloud-rain"></i>
                                   <span>${daily.precipitation_sum[i]}</span></div></td>`;
            }

            weatherTableHeader.innerHTML = headerHTML;
            weatherTableBody.innerHTML = `
                    <tr>${conditionHTML}</tr>
                    <tr>${tempHTML}</tr>
                    <tr>${humidityHTML}</tr>
                    <tr>${windHTML}</tr>
                    <tr>${rainHTML}</tr>
                `;
        }

        function renderFallbackWeatherData() {
            console.log("Using fallback weather data");
        }


        // ===== MAP FUNCTIONS =====
        // Konfigurasi kategori untuk peta 
        const categoryConfig = {
            'rumah makan': { icon: '🍽️', color: '#e74c3c', name: 'Rumah Makan/Restoran', class: 'legend-rumah-makan' },
            'restoran': { icon: '🍽️', color: '#e74c3c', name: 'Rumah Makan/Restoran', class: 'legend-rumah-makan' },
            'rumah makan/restoran': { icon: '🍽️', color: '#e74c3c', name: 'Rumah Makan/Restoran', class: 'legend-rumah-makan' },
            'bandara': { icon: '✈️', color: '#3498db', name: 'Bandara', class: 'legend-bandara' },
            'bank': { icon: '🏦', color: '#d35400', name: 'Bank', class: 'legend-bank' },
            'bus way': { icon: '🚌', color: '#16a085', name: 'Bus Way', class: 'legend-busway' },
            'busway': { icon: '🚌', color: '#16a085', name: 'Bus Way', class: 'legend-busway' },
            'masjid': { icon: '🕌', color: '#27ae60', name: 'Masjid', class: 'legend-masjid' }, 
            'industri': { icon: '🏭', color: '#8e44ad', name: 'Industri', class: 'legend-industri' },
            'hotel': { icon: '🏨', color: '#e67e22', name: 'Hotel', class: 'legend-hotel' },
            'rumah sakit': { icon: '🏥', color: '#e91e63', name: 'Rumah Sakit', class: 'legend-rs' },
            'rs': { icon: '🏥', color: '#e91e63', name: 'Rumah Sakit', class: 'legend-rs' },
            'bangunan/gedung/perkantoran': { icon: '🏢', color: '#2c3e50', name: 'Bangunan/Gedung/Kantor', class: 'legend-gedung' },
            'perkantoran': { icon: '🏢', color: '#2c3e50', name: 'Bangunan/Gedung/Kantor', class: 'legend-gedung' }
        };

        // Fungsi untuk membuat custom marker icon
        const customMarkerIcon = function(category) {
            const config = categoryConfig[category.toLowerCase()] || { icon: '🏢', color: '#000000', name: 'Bangunan/Gedung/Perkantoran', class: 'legend-default' };
            
            return L.divIcon({
                html: `
                    <div class="custom-marker-icon ${config.class}" 
                         style="background-color: ${config.color}; border-color: white; color: white; font-weight: bold;">
                        ${config.icon}
                    </div>
                `,
                className: 'custom-div-icon',
                iconSize: [36, 36],
                iconAnchor: [18, 36],
                popupAnchor: [0, -36]
            });
        };

        function initMap() {
            try {
                setTimeout(function() {
                    const mapElement = document.getElementById('map');
                    if (!mapElement) {
                        console.error('Map element not found');
                        return;
                    }

                    // Fokus ke kawasan bandara dengan zoom yang tepat
                    const map = L.map('map', {
                        preferCanvas: true,
                        zoomControl: true,
                        attributionControl: true,
                        scrollWheelZoom: false,
                        doubleClickZoom: false,
                        boxZoom: false,
                        keyboard: false,
                        zoomSnap: 0.5,
                        zoomDelta: 0.5
                    }).setView([1.1216, 104.1175], 14);
                    
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                        maxZoom: 14,
                        minZoom: 12,
                        errorTileUrl: 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjU2IiBoZWlnaHQ9IjI1NiIgdmlld0JveD0iMCAwIDI1NiAyNTYiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+CjxyZWN0IHdpZHRoPSIyNTYiIGhlaWdodD0iMjU2IiBmaWxsPSIjRjhGOUZBIi8+Cjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBkb21pbmFudC1iYXNlbGluZT0iY2VudHJhbCIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZmlsbD0iIzk5OUFBQSIgZm9udC1mYW1pbHk9IkFyaWFsLCBzYW5zLXNlcmlmIiBmb250LXNpemU9IjE0Ij5NYXAgVW5hdmFpbGFibGU8L3RleHQ+Cjwvc3ZnPg=='
                    }).addTo(map);
                    
                    map.zoomControl.setPosition('topright');
                    
                    const locations = <?php echo json_encode($locations); ?>;
                    
                    const layerGroups = {};
                    const markers = [];
                    
                    // Tambahkan marker untuk setiap lokasi
                    locations.forEach(function(location) {
                        const category = location.category.toLowerCase();
                        
                        // MASJID DITAMPILKAN KEMBALI DI PETA
                        const config = categoryConfig[category] || { icon: '🏢', color: '#000000', name: 'Bangunan/Gedung/Perkantoran', class: 'legend-default' };
                        
                        const marker = L.marker([location.latitude, location.longitude], {
                            icon: customMarkerIcon(category)
                        })
                        .addTo(map)
                        .bindPopup(`
                            <div style="min-width: 250px;">
                                <h6 class="fw-bold text-primary mb-2">${location.name}</h6>
                                <div class="mb-2">
                                    <span class="badge" style="background-color: ${config.color}; color: white;">
                                        ${config.icon} ${config.name}
                                    </span>
                                </div>
                                ${location.location_photo ? `
                                    <div class="mb-2">
                                        <img src="admin/uploaded_photo/${location.location_photo}" 
                                             style="width:100%;max-height:150px;object-fit:cover;border-radius:8px;border:1px solid #ddd;"
                                             onerror="this.style.display='none'">
                                    </div>
                                ` : ''}
                                <p class="mb-1 small">${location.description || 'Tidak ada deskripsi'}</p>
                                <small class="text-muted">
                                    <i class="bi bi-geo-alt"></i> 
                                    ${parseFloat(location.latitude).toFixed(6)}, ${parseFloat(location.longitude).toFixed(6)}
                                </small>
                            </div>
                        `);
                        
                        markers.push(marker);
                        
                        if (!layerGroups[location.category]) {
                            layerGroups[location.category] = L.layerGroup();
                        }
                        layerGroups[location.category].addLayer(marker);
                    });
                    
                    // Fit bounds dengan padding yang lebih kecil untuk fokus bandara
                    if (markers.length > 0) {
                        const group = new L.featureGroup(markers);
                        map.fitBounds(group.getBounds().pad(0.05));
                    } else {
                        // Fallback bounds untuk area bandara Hang Nadim
                        const bandaraBounds = L.latLngBounds(
                            [1.115, 104.110],
                            [1.128, 104.125]
                        );
                        map.fitBounds(bandaraBounds);
                    }
                    
                    // Tambahkan layer control jika ada layer groups
                    if (Object.keys(layerGroups).length > 0) {
                        const overlayMaps = {};
                        for (const category in layerGroups) {
                            const config = categoryConfig[category.toLowerCase()] || { icon: '🏢', name: category };
                            const displayName = `${config.icon} ${config.name}`;
                            overlayMaps[displayName] = layerGroups[category];
                        }
                        L.control.layers(null, overlayMaps).addTo(map);
                    }
                    
                    // Tambahkan scale control
                    L.control.scale({metric: true, imperial: false}).addTo(map);
                    
                    // Handle resize
                    setTimeout(function() {
                        map.invalidateSize();
                    }, 100);
                    
                    window.addEventListener('resize', function() {
                        setTimeout(function() {
                            map.invalidateSize();
                        }, 250);
                    });
                    
                }, 100);
                
            } catch (error) {
                console.error('Error inisialisasi peta:', error);
            } finally {
                setTimeout(function() {
                    const loadingOverlay = document.getElementById('loadingOverlay');
                    if (loadingOverlay) {
                        loadingOverlay.style.display = 'none';
                    }
                }, 500);
            }
        }

        // ===== FOOTER MAPS =====
        let mapDesktop = null;
        let mapMobile = null;

        function initFooterMaps() {
            const hangNadimCoords = [1.120826, 104.112638];

            // Peta Desktop
            const footerMapElement = document.getElementById("footer-map");
            if (footerMapElement) {
                try {
                    footerMapElement.innerHTML = "";

                    if (footerMapElement._leaflet_id) {
                        delete L.Map.Instances[footerMapElement._leaflet_id];
                    }

                    mapDesktop = L.map("footer-map", {
                        zoomControl: true,
                        dragging: true,
                        scrollWheelZoom: false,
                        tap: false,
                    }).setView(hangNadimCoords, 15);

                    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
                        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                        maxZoom: 18,
                        minZoom: 10,
                    }).addTo(mapDesktop);

                    L.marker(hangNadimCoords)
                        .addTo(mapDesktop)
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
                    console.error("Error peta desktop:", error);
                    footerMapElement.innerHTML = '<div style="padding: 40px; text-align: center; color: #666;">' +
                        '<i class="bi bi-map" style="font-size: 2rem;"></i><br>' +
                        "📍 Peta Lokasi Bandara Hang Nadim<br>" +
                        "<small>Tidak dapat memuat peta interaktif</small>" +
                        "</div>";
                }
            }

            // Peta Mobile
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
                    footerMapMobileElement.innerHTML = '<div style="padding: 40px; text-align: center; color: #666;">' +
                        '<i class="bi bi-map" style="font-size: 2rem;"></i><br>' +
                        "📍 Peta Lokasi Bandara Hang Nadim<br>" +
                        "<small>Tidak dapat memuat peta interaktif</small>" +
                        "</div>";
                }
            }

            // Perbaikan ukuran peta setelah render
            setTimeout(() => {
                if (mapDesktop) mapDesktop.invalidateSize();
                if (mapMobile) mapMobile.invalidateSize();
            }, 1000);
        }

        // ===== INITIALIZATION =====
        document.addEventListener("DOMContentLoaded", function() {
            // Inisialisasi peta utama
            setTimeout(initMap, 500);
            
            // Inisialisasi peta footer
            setTimeout(initFooterMaps, 1000);
            
            // Load data cuaca
            loadWeatherData();

            // Tampilkan modal iklan
            const iklanModal = new bootstrap.Modal(document.getElementById("iklanModal"));
            setTimeout(() => iklanModal.show(), 2000);

            // Animasi scroll
            const animatedElements = document.querySelectorAll(".animate-fadeIn");
            
            function checkScroll() {
                animatedElements.forEach((element) => {
                    const elementPosition = element.getBoundingClientRect().top;
                    const screenPosition = window.innerHeight / 1.3;

                    if (elementPosition < screenPosition) {
                        element.style.opacity = 1;
                        element.style.transform = "translateY(0)";
                    }
                });
            }

            animatedElements.forEach((element) => {
                element.style.opacity = 0;
                element.style.transform = "translateY(20px)";
                element.style.transition = "opacity 0.8s ease, transform 0.8s ease";
            });

            window.addEventListener("scroll", checkScroll);
            checkScroll();
        });

        // Handle page load dan transition
        window.addEventListener('load', function() {
            // Pastikan peta di-refresh setelah semua resources loaded
            setTimeout(function() {
                const map = L.DomUtil.get('map');
                if (map && map._leaflet_id) {
                    const leafletMap = L.DomUtil.get('map')._leaflet_map;
                    if (leafletMap) {
                        leafletMap.invalidateSize();
                    }
                }
            }, 300);
        });

        // Resize handler untuk footer maps
        window.addEventListener("resize", function () {
            setTimeout(() => {
                if (mapDesktop) mapDesktop.invalidateSize();
                if (mapMobile) mapMobile.invalidateSize();
            }, 300);
        });
    </script>

    <!-- Video Modal -->
    <div class="modal fade video-modal" id="videoModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="videoModalLabel">Video Batam Aerocity</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <!-- Content akan diisi oleh JavaScript -->
                </div>
            </div>
        </div>
    </div>

    
</body>
</html>