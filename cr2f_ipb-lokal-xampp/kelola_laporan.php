<?php
require 'koneksi.php';
require 'ui_layout.php';
cekLogin();

$role = $_SESSION['role'];

if ($role === 'pimpinan') {
    if (isset($_POST['tambah_barang'])) {
        $kd = generateID($conn, 'BARANG_FASILITAS', 'Kode_Barang', 'BRG', 3);
        $nm = mysqli_real_escape_string($conn, $_POST['nama_barang']);
        $st = (int) $_POST['stok'];
        mysqli_query($conn, "INSERT INTO BARANG_FASILITAS VALUES ('$kd', '$nm', $st)");
        header("Location: kelola_laporan.php?msg=Barang $nm ditambahkan.");
        exit;
    }
    if (isset($_POST['update_stok'])) {
        $kd = mysqli_real_escape_string($conn, $_POST['kode_barang']);
        $st = (int) $_POST['stok_baru'];
        mysqli_query($conn, "UPDATE BARANG_FASILITAS SET Stok_Tersedia=$st WHERE Kode_Barang='$kd'");
        header("Location: kelola_laporan.php?msg=Stok $kd diperbarui.");
        exit;
    }
    if (isset($_POST['tambah_lokasi'])) {
        $kd = generateID($conn, 'LOKASI', 'Kode_Lokasi', 'L', 3);
        $nm = mysqli_real_escape_string($conn, $_POST['nama_tempat']);
        $kw = mysqli_real_escape_string($conn, $_POST['kawasan']);
        $kp = (int) $_POST['kapasitas'];
        mysqli_query($conn, "INSERT INTO LOKASI VALUES ('$kd', '$nm', '$kw', $kp)");
        header("Location: kelola_laporan.php?msg=Ruangan $nm ditambahkan.");
        exit;
    }
}

$qRekapOrmawa = mysqli_query($conn, "
    SELECT o.Nama_Kabinet, o.Periode_Kepengurusan,
           COUNT(s.No_Surat) AS Total_Pengajuan,
           SUM(CASE WHEN s.Status_Akhir = 'Disetujui' THEN 1 ELSE 0 END) AS Total_Disetujui
    FROM ORMAWA_EKSEKUTIF_PKU o
    LEFT JOIN SURAT_PENGAJUAN s ON o.ID_Ormawa = s.ID_Ormawa
    GROUP BY o.ID_Ormawa, o.Nama_Kabinet, o.Periode_Kepengurusan
");

$qUtilisasiRuangan = mysqli_query($conn, "
    SELECT l.Nama_Tempat, l.Kapasitas_Orang,
           COUNT(j.ID_Sesi) AS Frekuensi_Dipakai,
           ROUND(AVG(s.Estimasi_Peserta / l.Kapasitas_Orang * 100), 1) AS Rata_Utilisasi_Persen
    FROM LOKASI l
    LEFT JOIN JADWAL_SESI j ON l.Kode_Lokasi = j.Kode_Lokasi
    LEFT JOIN SURAT_PENGAJUAN s ON j.No_Surat = s.No_Surat AND s.Status_Akhir = 'Disetujui'
    GROUP BY l.Kode_Lokasi, l.Nama_Tempat, l.Kapasitas_Orang
");

$qBarang = mysqli_query($conn, "SELECT * FROM BARANG_FASILITAS ORDER BY Kode_Barang");

renderHeader('Laporan & Inventaris', 'laporan');
?>

<h1 class="page-title"><?= $role === 'pimpinan' ? 'Inventaris & Laporan Utilisasi' : 'Laporan Utilisasi Aset' ?></h1>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="ipb-box h-100 mb-0">
            <div class="ipb-box-title">Rekapitulasi Pengajuan per Ormawa</div>
            <table class="table table-sm align-middle mb-0 small">
                <thead class="text-muted border-bottom">
                    <tr><th>Kabinet</th><th>Periode</th><th>Total</th><th>Disetujui</th></tr>
                </thead>
                <tbody>
                    <?php while ($ro = mysqli_fetch_assoc($qRekapOrmawa)): ?>
                    <tr>
                        <td class="fw-medium"><?= $ro['Nama_Kabinet'] ?></td>
                        <td><?= $ro['Periode_Kepengurusan'] ?></td>
                        <td><?= $ro['Total_Pengajuan'] ?></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?= $ro['Total_Disetujui'] ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-md-6">
        <div class="ipb-box h-100 mb-0">
            <div class="ipb-box-title">Rasio Utilisasi & Kepadatan Ruangan</div>
            <table class="table table-sm align-middle mb-0 small">
                <thead class="text-muted border-bottom">
                    <tr><th>Ruangan</th><th>Kapasitas</th><th>Sesi</th><th>Utilisasi</th></tr>
                </thead>
                <tbody>
                    <?php while ($ur = mysqli_fetch_assoc($qUtilisasiRuangan)): ?>
                    <tr>
                        <td class="fw-medium"><?= $ur['Nama_Tempat'] ?></td>
                        <td><?= $ur['Kapasitas_Orang'] ?> org</td>
                        <td><?= $ur['Frekuensi_Dipakai'] ?>x</td>
                        <td><?= $ur['Rata_Utilisasi_Persen'] ?? 0 ?>%</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($role === 'pimpinan'): ?>
<div class="row g-3">
    <div class="col-md-7">
        <div class="ipb-box h-100 mb-0">
            <div class="ipb-box-title">Kelola Stok Barang Fasilitas</div>
            <form method="POST" class="row g-2 mb-3">
                <div class="col-md-6"><input type="text" name="nama_barang" class="form-control form-control-sm" placeholder="Nama Barang Baru" required></div>
                <div class="col-md-3"><input type="number" name="stok" class="form-control form-control-sm" placeholder="Stok" min="0" required></div>
                <div class="col-md-3"><button type="submit" name="tambah_barang" class="btn btn-ipb btn-sm w-100">+ Tambah</button></div>
            </form>
            <table class="table table-sm align-middle mb-0 small">
                <thead class="text-muted border-bottom"><tr><th>Kode</th><th>Nama Barang</th><th>Update Stok</th></tr></thead>
                <tbody>
                    <?php while ($b = mysqli_fetch_assoc($qBarang)): ?>
                    <tr>
                        <td><?= $b['Kode_Barang'] ?></td>
                        <td><?= $b['Nama_Barang'] ?></td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="kode_barang" value="<?= $b['Kode_Barang'] ?>">
                                <input type="number" name="stok_baru" value="<?= $b['Stok_Tersedia'] ?>" min="0" class="form-control form-control-sm" style="width:85px">
                                <button type="submit" name="update_stok" class="btn btn-outline-ipb btn-sm">Simpan</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-md-5">
        <div class="ipb-box h-100 mb-0">
            <div class="ipb-box-title">Tambah Ruangan / Lokasi Baru</div>
            <form method="POST">
                <div class="mb-2">
                    <label class="form-label small text-muted">Nama Tempat / Ruangan</label>
                    <input type="text" name="nama_tempat" class="form-control form-control-sm" placeholder="Contoh: Ruang Kuliah CCR 1.01" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small text-muted">Kawasan</label>
                    <input type="text" name="kawasan" class="form-control form-control-sm" value="Kampus Dramaga" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small text-muted">Kapasitas Orang</label>
                    <input type="number" name="kapasitas" class="form-control form-control-sm" min="1" placeholder="120" required>
                </div>
                <button type="submit" name="tambah_lokasi" class="btn btn-ipb btn-sm w-100">+ Simpan Ruangan</button>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php renderFooter(); ?>
