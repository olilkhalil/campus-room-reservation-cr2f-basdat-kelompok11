<?php
require 'koneksi.php';
require 'ui_layout.php';
cekLogin();

$no_surat = mysqli_real_escape_string($conn, $_GET['no'] ?? '');
$role = $_SESSION['role'];

$qSurat = mysqli_query($conn, "
    SELECT s.*, b.Nama_Biro, o.Nama_Kabinet, a.Nama_Lengkap AS Pemohon, m.NIM, m.No_HP
    FROM SURAT_PENGAJUAN s
    JOIN KEPENGURUSAN k ON s.ID_Ormawa=k.ID_Ormawa AND s.ID_Biro=k.ID_Biro AND s.ID_Kepengurusan=k.ID_Kepengurusan
    JOIN BIRO_DEPARTEMEN b ON s.ID_Ormawa=b.ID_Ormawa AND s.ID_Biro=b.ID_Biro
    JOIN ORMAWA_EKSEKUTIF_PKU o ON s.ID_Ormawa=o.ID_Ormawa
    JOIN MAHASISWA m ON k.ID_Pengguna=m.ID_Pengguna
    JOIN AKUN_PENGGUNA a ON m.ID_Pengguna=a.ID_Pengguna
    WHERE s.No_Surat = '$no_surat'
");
$surat = mysqli_fetch_assoc($qSurat);
if (!$surat) die("Data surat tidak ditemukan.");

if (isset($_POST['ajukan_draf']) && $role === 'mahasiswa') {
    mysqli_query($conn, "UPDATE SURAT_PENGAJUAN SET Status_Akhir='Diajukan', Tgl_Pengajuan=CURDATE() WHERE No_Surat='$no_surat'");
    header("Location: detail_verifikasi.php?no=$no_surat&msg=Surat berhasil diajukan ke Pimpinan!");
    exit;
}

if (isset($_POST['verifikasi']) && $role === 'pimpinan') {
    $status_verif = mysqli_real_escape_string($conn, $_POST['status_verifikasi']);
    $catatan = mysqli_real_escape_string($conn, $_POST['catatan_revisi']);
    $id_jejak = generateID($conn, 'JEJAK_PERSETUJUAN_PIMPINAN', 'ID_Jejak', 'J', 3);
    $pejabat_info = "[{$_SESSION['nama_lengkap']} - {$_SESSION['jabatan']}] " . $catatan;

    mysqli_begin_transaction($conn);
    try {
        mysqli_query($conn, "
            INSERT INTO JEJAK_PERSETUJUAN_PIMPINAN (ID_Jejak, No_Surat, Tgl_Waktu_Klik, Status_Verifikasi, Catatan_Revisi)
            VALUES ('$id_jejak', '$no_surat', NOW(), '$status_verif', '$pejabat_info')
        ");

        $status_surat_baru = match($status_verif) {
            'ACC'     => 'Disetujui',
            'Ditolak' => 'Ditolak',
            'Revisi'  => 'Draf',
        };
        mysqli_query($conn, "UPDATE SURAT_PENGAJUAN SET Status_Akhir='$status_surat_baru' WHERE No_Surat='$no_surat'");

        if ($status_verif === 'ACC' && $surat['Status_Akhir'] !== 'Disetujui') {
            $qKrj = mysqli_query($conn, "SELECT Kode_Barang, Jumlah_Dipinjam FROM KERANJANG_PINJAM_BARANG WHERE No_Surat='$no_surat'");
            while ($item = mysqli_fetch_assoc($qKrj)) {
                $kd = $item['Kode_Barang'];
                $jml = (int) $item['Jumlah_Dipinjam'];
                mysqli_query($conn, "UPDATE BARANG_FASILITAS SET Stok_Tersedia = Stok_Tersedia - $jml WHERE Kode_Barang='$kd' AND Stok_Tersedia >= $jml");
            }
        }

        mysqli_commit($conn);
        header("Location: detail_verifikasi.php?no=$no_surat&msg=Keputusan ($status_verif) berhasil disimpan!");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($conn);
        die("Error verifikasi: " . $e->getMessage());
    }
}

$qSesi = mysqli_query($conn, "
    SELECT j.*, l.Nama_Tempat, l.Kawasan 
    FROM JADWAL_SESI j JOIN LOKASI l ON j.Kode_Lokasi=l.Kode_Lokasi 
    WHERE j.No_Surat='$no_surat' ORDER BY j.ID_Sesi
");
$qBarang = mysqli_query($conn, "
    SELECT k.*, b.Nama_Barang 
    FROM KERANJANG_PINJAM_BARANG k JOIN BARANG_FASILITAS b ON k.Kode_Barang=b.Kode_Barang 
    WHERE k.No_Surat='$no_surat' ORDER BY k.ID_Keranjang
");
$qJejak = mysqli_query($conn, "
    SELECT * FROM JEJAK_PERSETUJUAN_PIMPINAN WHERE No_Surat='$no_surat' ORDER BY Tgl_Waktu_Klik DESC
");

renderHeader("Detail $no_surat", 'dashboard');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="page-title mb-0">Detail Pengajuan: <?= $surat['No_Surat'] ?></h1>
    <a href="index.php" class="btn btn-outline-ipb btn-sm">&larr; Kembali ke Dashboard</a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success py-2 small"><?= htmlspecialchars($_GET['msg']) ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-md-8">
        <div class="ipb-box">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <div class="ipb-box-title mb-0"><?= htmlspecialchars($surat['Nama_Kegiatan']) ?></div>
                <span class="badge bg-light text-dark border px-3 py-1"><?= $surat['Status_Akhir'] ?></span>
            </div>

            <table class="table table-borderless table-sm mb-4 small">
                <tr><td class="text-muted" width="28%">Perihal Surat</td><td>: <?= htmlspecialchars($surat['Perihal_Surat']) ?></td></tr>
                <tr><td class="text-muted">Pemohon</td><td>: <?= htmlspecialchars($surat['Pemohon']) ?> (NIM: <?= $surat['NIM'] ?>)</td></tr>
                <tr><td class="text-muted">Ormawa / Biro</td><td>: <?= $surat['Nama_Biro'] ?> &mdash; <?= $surat['Nama_Kabinet'] ?></td></tr>
                <tr><td class="text-muted">Estimasi Peserta</td><td>: <?= $surat['Estimasi_Peserta'] ?> Orang</td></tr>
                <tr><td class="text-muted">Tanggal Pengajuan</td><td>: <?= $surat['Tgl_Pengajuan'] ?></td></tr>
            </table>

            <div class="fw-semibold small text-uppercase text-muted mb-2">Jadwal Sesi & Lokasi</div>
            <table class="table table-sm table-bordered mb-4 small">
                <thead class="table-light">
                    <tr><th>Sesi</th><th>Ruangan</th><th>Tanggal</th><th>Waktu</th></tr>
                </thead>
                <tbody>
                    <?php while ($s = mysqli_fetch_assoc($qSesi)): ?>
                    <tr>
                        <td><?= $s['ID_Sesi'] ?></td>
                        <td><?= $s['Nama_Tempat'] ?> (<?= $s['Kawasan'] ?>)</td>
                        <td><?= $s['Tgl_Pelaksanaan'] ?></td>
                        <td><?= substr($s['Jam_Mulai'],0,5) ?> - <?= substr($s['Jam_Selesai'],0,5) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="fw-semibold small text-uppercase text-muted mb-2">Keranjang Pinjam Barang</div>
            <table class="table table-sm table-bordered mb-0 small">
                <thead class="table-light">
                    <tr><th>ID</th><th>Kode</th><th>Nama Barang</th><th>Jumlah</th></tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($qBarang) === 0): ?>
                        <tr><td colspan="4" class="text-center text-muted">Tidak ada peminjaman barang.</td></tr>
                    <?php endif; ?>
                    <?php while ($b = mysqli_fetch_assoc($qBarang)): ?>
                    <tr>
                        <td><?= $b['ID_Keranjang'] ?></td>
                        <td><?= $b['Kode_Barang'] ?></td>
                        <td><?= $b['Nama_Barang'] ?></td>
                        <td><?= $b['Jumlah_Dipinjam'] ?> unit</td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <?php if ($role === 'mahasiswa' && $surat['Status_Akhir'] === 'Draf'): ?>
                <form method="POST" class="mt-3">
                    <button type="submit" name="ajukan_draf" class="btn btn-ipb btn-sm px-3">Ajukan Draf Ini Sekarang</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-md-4">
        <?php if ($role === 'pimpinan' && $surat['Status_Akhir'] !== 'Draf'): ?>
        <div class="ipb-box">
            <div class="ipb-box-title">Disposisi Verifikasi Pimpinan</div>
            <form method="POST">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Keputusan</label>
                    <select name="status_verifikasi" class="form-select form-select-sm" required>
                        <option value="ACC">ACC (Setujui Pengajuan)</option>
                        <option value="Revisi">Revisi (Kembalikan ke Pemohon)</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan / Keterangan</label>
                    <textarea name="catatan_revisi" class="form-control form-control-sm" rows="3" placeholder="Tulis catatan verifikasi..."></textarea>
                </div>
                <button type="submit" name="verifikasi" class="btn btn-ipb btn-sm w-100">Simpan Keputusan</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="ipb-box">
            <div class="ipb-box-title">Jejak Persetujuan Pimpinan</div>
            <?php if (mysqli_num_rows($qJejak) === 0): ?>
                <div class="text-muted small">Belum ada riwayat verifikasi.</div>
            <?php endif; ?>
            <?php while ($j = mysqli_fetch_assoc($qJejak)): ?>
                <div class="border-start border-2 ps-3 mb-3" style="border-color: #0f2c6f !important;">
                    <span class="badge bg-light text-dark border"><?= $j['Status_Verifikasi'] ?></span>
                    <div class="text-muted" style="font-size: 0.75rem;"><?= $j['Tgl_Waktu_Klik'] ?></div>
                    <div class="small mt-1"><?= htmlspecialchars($j['Catatan_Revisi'] ?? '-') ?></div>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php renderFooter(); ?>
