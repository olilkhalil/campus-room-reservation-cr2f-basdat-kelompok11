<?php
function renderHeader($title, $activeMenu = 'dashboard') {
    $nama = $_SESSION['nama_lengkap'] ?? 'Pengguna';
    $role = $_SESSION['role'] ?? 'mahasiswa';
    $subInfo = ($role === 'pimpinan') ? ($_SESSION['jabatan'] ?? 'Pimpinan') : ($_SESSION['info_ormawa'] ?? 'Mahasiswa');
    
    // Ambil 2 huruf inisial nama untuk avatar bulat ala CLASS IPB
    $words = explode(' ', trim($nama));
    $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - CR2F IPB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --ipb-navy: #0f2c6f;
            --ipb-blue: #1a4bb8;
            --border-soft: #dee2e6;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: #ffffff;
            color: #1d2125;
            font-size: 0.925rem;
        }
        /* Navbar ala CLASS IPB */
        .ipb-navbar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--border-soft);
            height: 62px;
            padding: 0 1.5rem;
        }
        .ipb-brand-logo {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--ipb-navy);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.75rem;
            letter-spacing: 0.5px;
            border: 2px solid #2b59c3;
        }
        .ipb-nav-link {
            color: #1d2125;
            text-decoration: none;
            padding: 1.15rem 0.9rem;
            font-weight: 500;
            font-size: 0.92rem;
            border-bottom: 3px solid transparent;
            transition: all 0.15s ease;
        }
        .ipb-nav-link:hover {
            color: var(--ipb-navy);
            background-color: #f8f9fa;
        }
        .ipb-nav-link.active {
            color: var(--ipb-navy);
            font-weight: 600;
            border-bottom: 3px solid var(--ipb-navy);
        }
        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: #e9ecef;
            color: #495057;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            border: 1px solid #ced4da;
        }
        /* Container Utama ala Dashboard Moodle */
        .main-wrapper {
            max-width: 1060px;
            margin: 0 auto;
            padding: 2rem 1.25rem 4rem;
        }
        .page-title {
            font-size: 1.65rem;
            font-weight: 700;
            color: #1d2125;
            margin-bottom: 1.25rem;
        }
        /* Kotak Clean Bordered ala CLASS IPB */
        .ipb-box {
            background: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 8px;
            padding: 1.35rem 1.5rem;
            margin-bottom: 1.25rem;
        }
        .ipb-box-title {
            font-size: 1.05rem;
            font-weight: 700;
            margin-bottom: 0.9rem;
            color: #1d2125;
        }
        /* Thumbnail Pola Geometris ala Course Overview */
        .geo-thumb {
            width: 68px;
            height: 68px;
            border-radius: 8px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: rgba(255,255,255,0.9);
            font-weight: 700;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        .geo-1 { background: linear-gradient(135deg, #2b3a4a 0%, #3f5368 100%); }
        .geo-2 { background: linear-gradient(135deg, #1b3b82 0%, #2d5be3 100%); }
        .geo-3 { background: linear-gradient(135deg, #4b5563 0%, #6b7280 100%); }
        .geo-4 { background: linear-gradient(135deg, #0f766e 0%, #14b8a6 100%); }
        .geo-5 { background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%); }

        .course-list-item {
            padding: 1rem 0;
            border-bottom: 1px solid #eceef0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .course-list-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .btn-ipb {
            background-color: var(--ipb-navy);
            color: #fff;
            border: none;
            font-weight: 500;
        }
        .btn-ipb:hover {
            background-color: var(--ipb-blue);
            color: #fff;
        }
        .btn-outline-ipb {
            border: 1px solid #ced4da;
            color: #1d2125;
            background: #fff;
            font-size: 0.875rem;
        }
        .btn-outline-ipb:hover {
            background: #f8f9fa;
            border-color: #adb5bd;
        }
    </style>
</head>
<body>

<header class="ipb-navbar d-flex align-items-center justify-content-between sticky-top">
    <div class="d-flex align-items-center gap-3">
        <a href="index.php" class="text-decoration-none d-flex align-items-center gap-2">
            <img src="logo_ipb.png" alt="Logo IPB" style="width: 38px; height: 38px; object-fit: contain;">
        </a>
        <nav class="d-none d-md-flex align-items-center ms-2">
            <a href="index.php" class="ipb-nav-link <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <?php if ($role === 'mahasiswa' && !empty($_SESSION['id_kepengurusan'])): ?>
                <a href="pengajuan.php" class="ipb-nav-link <?= $activeMenu === 'pengajuan' ? 'active' : '' ?>">Ajukan Peminjaman</a>
            <?php endif; ?>
            <a href="kelola_laporan.php" class="ipb-nav-link <?= $activeMenu === 'laporan' ? 'active' : '' ?>">
                <?= $role === 'pimpinan' ? 'Inventaris & Laporan' : 'Laporan Aset' ?>
            </a>
        </nav>
    </div>

    <div class="d-flex align-items-center gap-3">
        <div class="text-end d-none sm-block d-md-block">
            <div class="fw-semibold lh-sm" style="font-size: 0.85rem;"><?= htmlspecialchars($nama) ?></div>
            <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($subInfo) ?></div>
        </div>
        <div class="dropdown">
            <div class="avatar-circle dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <?= $initials ?>
            </div>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                <li class="px-3 py-2 border-bottom">
                    <div class="fw-bold small"><?= htmlspecialchars($nama) ?></div>
                    <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></div>
                </li>
                <li><a class="dropdown-item small py-2" href="index.php">Dashboard Utama</a></li>
                <?php if ($role === 'mahasiswa' && !empty($_SESSION['id_kepengurusan'])): ?>
                    <li><a class="dropdown-item small py-2" href="pengajuan.php">+ Buat Pengajuan Baru</a></li>
                <?php endif; ?>
                <li><a class="dropdown-item small py-2" href="kelola_laporan.php">Laporan Utilisasi</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item small py-2 text-danger fw-semibold" href="logout.php">Log out</a></li>
            </ul>
        </div>
    </div>
</header>

<div class="main-wrapper">
<?php
}

function renderFooter() {
?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php
}
?>
