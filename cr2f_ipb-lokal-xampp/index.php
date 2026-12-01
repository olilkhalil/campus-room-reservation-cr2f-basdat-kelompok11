<?php
require 'koneksi.php';
require 'ui_layout.php';
cekLogin();

$role = $_SESSION['role'];

// Pembatalan pengajuan oleh mahasiswa jika masih Draf / Diajukan
if (isset($_GET['hapus']) && $role === 'mahasiswa') {
    $no_hapus = mysqli_real_escape_string($conn, $_GET['hapus']);
    $cek = mysqli_query($conn, "SELECT Status_Akhir FROM SURAT_PENGAJUAN WHERE No_Surat='$no_hapus' AND ID_Kepengurusan='{$_SESSION['id_kepengurusan']}'");
    if ($r = mysqli_fetch_assoc($cek)) {
        if (in_array($r['Status_Akhir'], ['Draf', 'Diajukan'])) {
            mysqli_query($conn, "DELETE FROM KERANJANG_PINJAM_BARANG WHERE No_Surat='$no_hapus'");
            mysqli_query($conn, "DELETE FROM JADWAL_SESI WHERE No_Surat='$no_hapus'");
            mysqli_query($conn, "DELETE FROM JEJAK_PERSETUJUAN_PIMPINAN WHERE No_Surat='$no_hapus'");
            mysqli_query($conn, "DELETE FROM SURAT_PENGAJUAN WHERE No_Surat='$no_hapus'");
            header("Location: index.php?msg=Pengajuan $no_hapus berhasil dibatalkan.");
            exit;
        }
    }
}

// Filter Pencarian & Status
$cari = mysqli_real_escape_string($conn, $_GET['q'] ?? '');
$filterStatus = mysqli_real_escape_string($conn, $_GET['status'] ?? '');

$whereExtra = "";
if ($cari !== '') {
    $whereExtra .= " AND (s.Nama_Kegiatan LIKE '%$cari%' OR s.No_Surat LIKE '%$cari%' OR b.Nama_Biro LIKE '%$cari%')";
}
if ($filterStatus !== '') {
    $whereExtra .= " AND s.Status_Akhir = '$filterStatus'";
}

if ($role === 'pimpinan') {
    $qSurat = mysqli_query($conn, "
        SELECT s.*, b.Nama_Biro, o.Nama_Kabinet, a.Nama_Lengkap AS Pemohon
        FROM SURAT_PENGAJUAN s
        JOIN KEPENGURUSAN k ON s.ID_Ormawa=k.ID_Ormawa AND s.ID_Biro=k.ID_Biro AND s.ID_Kepengurusan=k.ID_Kepengurusan
        JOIN BIRO_DEPARTEMEN b ON s.ID_Ormawa=b.ID_Ormawa AND s.ID_Biro=b.ID_Biro
        JOIN ORMAWA_EKSEKUTIF_PKU o ON s.ID_Ormawa=o.ID_Ormawa
        JOIN AKUN_PENGGUNA a ON k.ID_Pengguna=a.ID_Pengguna
        WHERE s.Status_Akhir != 'Draf' $whereExtra
        ORDER BY s.Tgl_Pengajuan DESC
    ");
} else {
    $id_kep = $_SESSION['id_kepengurusan'] ?? '';
    $qSurat = mysqli_query($conn, "
        SELECT s.*, b.Nama_Biro, o.Nama_Kabinet
        FROM SURAT_PENGAJUAN s
        JOIN BIRO_DEPARTEMEN b ON s.ID_Ormawa=b.ID_Ormawa AND s.ID_Biro=b.ID_Biro
        JOIN ORMAWA_EKSEKUTIF_PKU o ON s.ID_Ormawa=o.ID_Ormawa
        WHERE s.ID_Kepengurusan = '$id_kep' $whereExtra
        ORDER BY s.Tgl_Pengajuan DESC
    ");
}

$tgl_cek = $_GET['tgl_cek'] ?? date('Y-m-d');
$qLokasi = mysqli_query($conn, "SELECT * FROM LOKASI ORDER BY Kode_Lokasi");
$qBarang = mysqli_query($conn, "SELECT * FROM BARANG_FASILITAS ORDER BY Kode_Barang");

renderHeader('Dashboard', 'dashboard');
?>

<h1 class="page-title">Dashboard</h1>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success border py-2 small"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<!-- Banner Identitas Tengah ala CLASS IPB -->
<div class="ipb-box text-center py-4">
    <div class="d-inline-flex align-items-center justify-content-center gap-3">
        <img src="logo_ipb.png" alt="Logo IPB" style="width: 56px; height: 56px; object-fit: contain;">
        <div class="text-start">
            <div style="font-size: 1.55rem; font-weight: 400; letter-spacing: 0.5px; line-height: 1.1;">
                <strong style="font-weight: 700; color: #0f2c6f;">PORTAL CR2F</strong> CCR IPB
            </div>
            <div class="text-muted small">Common Class Room - Sistem Peminjaman Ruangan & Fasilitas</div>
        </div>
    </div>
</div>

<!-- Kotak Pengumuman / Status Akses ala Latest announcements -->
<div class="ipb-box">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <div class="ipb-box-title mb-1">Informasi & Pintasan Sistem</div>
            <div class="text-muted small">
                <?php if ($role === 'pimpinan'): ?>
                    Anda masuk sebagai <strong>Verifikator Pimpinan (<?= $_SESSION['jabatan'] ?>)</strong>. Klik surat di bawah untuk disposisi ACC, Revisi, atau Penolakan.
                <?php elseif (!empty($_SESSION['id_kepengurusan'])): ?>
                    Terdaftar sebagai <strong><?= $_SESSION['info_ormawa'] ?></strong>. Pengajuan peminjaman ruangan wajib dilakukan minimal <strong>H-3</strong> sebelum kegiatan.
                <?php else: ?>
                    Akun mahasiswa Anda belum terhubung ke kepengurusan Ormawa aktif.
                <?php endif; ?>
            </div>
        </div>
        <?php if ($role === 'mahasiswa' && !empty($_SESSION['id_kepengurusan'])): ?>
            <a href="pengajuan.php" class="btn btn-ipb btn-sm px-3 py-2">+ Ajukan Peminjaman Baru</a>
        <?php endif; ?>
    </div>
</div>

<!-- Daftar Pengajuan Bergaya "Course overview" CLASS IPB -->
<div class="ipb-box">
    <div class="ipb-box-title">
        <?= $role === 'pimpinan' ? 'Daftar Surat Pengajuan Masuk' : 'Riwayat Pengajuan Peminjaman' ?>
    </div>

    <!-- Bar Pencarian & Filter ala Moodle -->
    <form method="GET" class="d-flex flex-wrap gap-2 mb-3">
        <input type="text" name="q" value="<?= htmlspecialchars($cari) ?>" class="form-control form-control-sm" style="max-width: 240px;" placeholder="Search kegiatan / no. surat...">
        <select name="status" class="form-select form-select-sm" style="max-width: 170px;" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <option value="Diajukan" <?= $filterStatus==='Diajukan'?'selected':'' ?>>Diajukan</option>
            <option value="Disetujui" <?= $filterStatus==='Disetujui'?'selected':'' ?>>Disetujui</option>
            <option value="Ditolak" <?= $filterStatus==='Ditolak'?'selected':'' ?>>Ditolak</option>
            <option value="Draf" <?= $filterStatus==='Draf'?'selected':'' ?>>Draf</option>
        </select>
        <button type="submit" class="btn btn-outline-ipb btn-sm px-3">Filter</button>
        <?php if ($cari !== '' || $filterStatus !== ''): ?>
            <a href="index.php" class="btn btn-link btn-sm text-decoration-none text-muted">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (mysqli_num_rows($qSurat) === 0): ?>
        <div class="text-muted small py-3">Tidak ada data pengajuan yang ditemukan.</div>
    <?php endif; ?>

    <?php 
    $idx = 1;
    while ($row = mysqli_fetch_assoc($qSurat)): 
        $geoClass = 'geo-' . (($idx++ % 5) + 1);
        $badgeStyle = match($row['Status_Akhir']) {
            'Disetujui' => 'bg-success-subtle text-success border border-success-subtle',
            'Ditolak'   => 'bg-danger-subtle text-danger border border-danger-subtle',
            'Diajukan'  => 'bg-warning-subtle text-dark border border-warning-subtle',
            default     => 'bg-secondary-subtle text-secondary border'
        };
    ?>
    <div class="course-list-item">
        <div class="d-flex align-items-center gap-3">
            <div class="geo-thumb <?= $geoClass ?>"><?= htmlspecialchars($row['No_Surat']) ?></div>
            <div>
                <div class="text-muted" style="font-size: 0.78rem;">
                    | <?= htmlspecialchars($row['No_Surat']) ?> &bull; Tgl Ajuan: <?= $row['Tgl_Pengajuan'] ?> &bull; <?= $row['Estimasi_Peserta'] ?> Peserta
                </div>
                <a href="detail_verifikasi.php?no=<?= $row['No_Surat'] ?>" class="text-decoration-none fw-semibold d-block" style="color: #1a4bb8; font-size: 0.98rem;">
                    <?= htmlspecialchars($row['Nama_Kegiatan']) ?>
                </a>
                <div class="text-muted" style="font-size: 0.82rem;">
                    <?= htmlspecialchars($row['Nama_Biro']) ?> (<?= htmlspecialchars($row['Nama_Kabinet']) ?>)
                    <?= isset($row['Pemohon']) ? ' &mdash; Pemohon: ' . htmlspecialchars($row['Pemohon']) : '' ?>
                </div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-1 <?= $badgeStyle ?>" style="font-weight: 500;">
                <?= $row['Status_Akhir'] ?>
            </span>
            <div class="dropdown">
                <button class="btn btn-sm text-muted px-2" type="button" data-bs-toggle="dropdown">&#8942;</button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                    <li>
                        <a class="dropdown-item" href="detail_verifikasi.php?no=<?= $row['No_Surat'] ?>">
                            <?= $role === 'pimpinan' ? 'Buka & Verifikasi Surat' : 'Lihat Detail & Jejak' ?>
                        </a>
                    </li>
                    <?php if ($role === 'mahasiswa' && in_array($row['Status_Akhir'], ['Draf', 'Diajukan'])): ?>
                        <li>
                            <a class="dropdown-item text-danger" href="index.php?hapus=<?= $row['No_Surat'] ?>" onclick="return confirm('Batalkan pengajuan ini?')">
                                Batalkan Pengajuan
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>

<!-- Live Availability Ruangan & Stok Barang -->
<div class="row g-3">
    <div class="col-md-7">
        <div class="ipb-box h-100 mb-0">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="ipb-box-title mb-0">Ketersediaan Ruangan</div>
                <form method="GET" class="d-flex gap-2">
                    <input type="date" name="tgl_cek" value="<?= $tgl_cek ?>" class="form-control form-control-sm">
                    <button class="btn btn-outline-ipb btn-sm">Cek</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0" style="font-size: 0.85rem;">
                    <thead class="text-muted border-bottom">
                        <tr>
                            <th>Ruangan</th>
                            <th>Kapasitas</th>
                            <th>Status (<?= $tgl_cek ?>)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($lok = mysqli_fetch_assoc($qLokasi)): 
                            $kd = $lok['Kode_Lokasi'];
                            $qJadwal = mysqli_query($conn, "
                                SELECT j.Jam_Mulai, j.Jam_Selesai, s.Nama_Kegiatan 
                                FROM JADWAL_SESI j
                                JOIN SURAT_PENGAJUAN s ON j.No_Surat = s.No_Surat
                                WHERE j.Kode_Lokasi = '$kd' AND j.Tgl_Pelaksanaan = '$tgl_cek' AND s.Status_Akhir IN ('Diajukan', 'Disetujui')
                            ");
                        ?>
                        <tr>
                            <td>
                                <span class="fw-semibold"><?= $lok['Nama_Tempat'] ?></span>
                                <div class="text-muted" style="font-size: 0.75rem;"><?= $lok['Kode_Lokasi'] ?> &bull; <?= $lok['Kawasan'] ?></div>
                            </td>
                            <td><?= $lok['Kapasitas_Orang'] ?> org</td>
                            <td>
                                <?php if (mysqli_num_rows($qJadwal) === 0): ?>
                                    <span class="text-success">Tersedia</span>
                                <?php else: ?>
                                    <?php while ($jd = mysqli_fetch_assoc($qJadwal)): ?>
                                        <div class="text-danger" style="font-size: 0.78rem;">
                                            <?= substr($jd['Jam_Mulai'],0,5) ?>-<?= substr($jd['Jam_Selesai'],0,5) ?> (<?= htmlspecialchars($jd['Nama_Kegiatan']) ?>)
                                        </div>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="ipb-box h-100 mb-0">
            <div class="ipb-box-title">Stok Fasilitas Real-Time</div>
            <table class="table table-sm align-middle mb-0" style="font-size: 0.85rem;">
                <thead class="text-muted border-bottom">
                    <tr>
                        <th>Nama Barang</th>
                        <th class="text-end">Tersedia</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($brg = mysqli_fetch_assoc($qBarang)): ?>
                    <tr>
                        <td>
                            <span class="fw-medium"><?= $brg['Nama_Barang'] ?></span>
                            <span class="text-muted small ms-1">(<?= $brg['Kode_Barang'] ?>)</span>
                        </td>
                        <td class="text-end">
                            <span class="badge bg-light text-dark border"><?= $brg['Stok_Tersedia'] ?> unit</span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
