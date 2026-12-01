<?php
require 'koneksi.php';
require 'ui_layout.php';
cekLogin();

if ($_SESSION['role'] !== 'mahasiswa' || empty($_SESSION['id_kepengurusan'])) {
    die("Akses ditolak: Hanya pengurus Ormawa aktif yang dapat membuat pengajuan.");
}

$no_surat_baru = generateID($conn, 'SURAT_PENGAJUAN', 'No_Surat', 'SP', 3);
$qLokasi = mysqli_query($conn, "SELECT * FROM LOKASI ORDER BY Nama_Tempat");
$lokasiList = mysqli_fetch_all($qLokasi, MYSQLI_ASSOC);

$qBarang = mysqli_query($conn, "SELECT * FROM BARANG_FASILITAS WHERE Stok_Tersedia > 0 ORDER BY Nama_Barang");
$barangList = mysqli_fetch_all($qBarang, MYSQLI_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_surat = mysqli_real_escape_string($conn, $_POST['no_surat']);
    $perihal  = mysqli_real_escape_string($conn, $_POST['perihal_surat']);
    $kegiatan = mysqli_real_escape_string($conn, $_POST['nama_kegiatan']);
    $peserta  = (int) $_POST['estimasi_peserta'];
    $tgl_ajukan = date('Y-m-d');
    $status_akhir = ($_POST['aksi_submit'] === 'draf') ? 'Draf' : 'Diajukan';

    $id_ormawa = $_SESSION['id_ormawa'];
    $id_biro   = $_SESSION['id_biro'];
    $id_kep    = $_SESSION['id_kepengurusan'];

    $sesi_lokasi = $_POST['kode_lokasi'] ?? [];
    $sesi_tgl    = $_POST['tgl_pelaksanaan'] ?? [];
    $sesi_mulai  = $_POST['jam_mulai'] ?? [];
    $sesi_selesai= $_POST['jam_selesai'] ?? [];

    $brg_kode    = $_POST['kode_barang'] ?? [];
    $brg_jumlah  = $_POST['jumlah_dipinjam'] ?? [];

    if (empty($sesi_lokasi)) {
        $errors[] = "Minimal harus menambahkan 1 jadwal sesi ruangan.";
    }

    $tanggal_per_lokasi = [];
    foreach ($sesi_lokasi as $i => $kd_lok) {
        $tgl = $sesi_tgl[$i];
        $jm  = $sesi_mulai[$i];
        $js  = $sesi_selesai[$i];

        if ($js <= $jm) {
            $errors[] = "Sesi #" . ($i+1) . ": Jam selesai harus lebih besar dari jam mulai.";
        }

        $selisih_hari = (strtotime($tgl) - strtotime($tgl_ajukan)) / 86400;
        if ($status_akhir === 'Diajukan' && $selisih_hari < 3) {
            $errors[] = "Auto-Reject (Aturan H-3): Tanggal pelaksanaan ($tgl) pada Sesi #" . ($i+1) . " kurang dari H-3 dari hari ini ($tgl_ajukan).";
        }

        $qBentrok = mysqli_query($conn, "
            SELECT j.*, s.Nama_Kegiatan 
            FROM JADWAL_SESI j
            JOIN SURAT_PENGAJUAN s ON j.No_Surat = s.No_Surat
            WHERE j.Kode_Lokasi = '$kd_lok'
              AND j.Tgl_Pelaksanaan = '$tgl'
              AND s.Status_Akhir IN ('Diajukan', 'Disetujui')
              AND ('$jm' < j.Jam_Selesai AND '$js' > j.Jam_Mulai)
        ");
        if ($b = mysqli_fetch_assoc($qBentrok)) {
            $errors[] = "Bentrok Jadwal pada Sesi #" . ($i+1) . ": Ruangan $kd_lok tanggal $tgl sudah dipakai kegiatan '{$b['Nama_Kegiatan']}' ({$b['Jam_Mulai']} - {$b['Jam_Selesai']}).";
        }

        $tanggal_per_lokasi[$kd_lok][] = $tgl;
    }

    foreach ($tanggal_per_lokasi as $kd_lok => $tgls) {
        $unique_dates = array_unique($tgls);
        sort($unique_dates);
        $streak = 1;
        for ($k = 1; $k < count($unique_dates); $k++) {
            $diff = (strtotime($unique_dates[$k]) - strtotime($unique_dates[$k-1])) / 86400;
            if ($diff == 1) {
                $streak++;
                if ($streak > 3) {
                    $errors[] = "Aturan Durasi Maksimal: Ruangan $kd_lok tidak boleh dipinjam lebih dari 3 hari berturut-turut.";
                    break;
                }
            } else {
                $streak = 1;
            }
        }
    }

    $total_minta_barang = [];
    foreach ($brg_kode as $idx => $kd_brg) {
        if (!empty($kd_brg)) {
            $jml = (int) $brg_jumlah[$idx];
            if ($jml <= 0) $errors[] = "Jumlah peminjaman barang harus lebih dari 0.";
            $total_minta_barang[$kd_brg] = ($total_minta_barang[$kd_brg] ?? 0) + $jml;
        }
    }
    foreach ($total_minta_barang as $kd_brg => $tot) {
        $qStok = mysqli_query($conn, "SELECT Nama_Barang, Stok_Tersedia FROM BARANG_FASILITAS WHERE Kode_Barang='$kd_brg'");
        $st = mysqli_fetch_assoc($qStok);
        if ($tot > $st['Stok_Tersedia']) {
            $errors[] = "Stok Tidak Cukup: Permintaan {$st['Nama_Barang']} ($tot unit) melebihi stok tersedia ({$st['Stok_Tersedia']} unit).";
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $sqlSurat = "INSERT INTO SURAT_PENGAJUAN (No_Surat, ID_Ormawa, ID_Biro, ID_Kepengurusan, Perihal_Surat, Nama_Kegiatan, Estimasi_Peserta, Tgl_Pengajuan, Status_Akhir)
                         VALUES ('$no_surat', '$id_ormawa', '$id_biro', '$id_kep', '$perihal', '$kegiatan', $peserta, '$tgl_ajukan', '$status_akhir')";
            if (!mysqli_query($conn, $sqlSurat)) throw new Exception(mysqli_error($conn));

            foreach ($sesi_lokasi as $i => $kd_lok) {
                $id_sesi = 'S' . str_pad($i + 1, 3, '0', STR_PAD_LEFT);
                $tgl = mysqli_real_escape_string($conn, $sesi_tgl[$i]);
                $jm  = mysqli_real_escape_string($conn, $sesi_mulai[$i]);
                $js  = mysqli_real_escape_string($conn, $sesi_selesai[$i]);
                $sqlSesi = "INSERT INTO JADWAL_SESI (No_Surat, ID_Sesi, Kode_Lokasi, Tgl_Pelaksanaan, Jam_Mulai, Jam_Selesai)
                            VALUES ('$no_surat', '$id_sesi', '$kd_lok', '$tgl', '$jm', '$js')";
                if (!mysqli_query($conn, $sqlSesi)) throw new Exception(mysqli_error($conn));
            }

            $no_krj = 1;
            foreach ($total_minta_barang as $kd_brg => $jml) {
                $id_krj = 'KP' . str_pad($no_krj++, 3, '0', STR_PAD_LEFT);
                $sqlKrj = "INSERT INTO KERANJANG_PINJAM_BARANG (No_Surat, ID_Keranjang, Kode_Barang, Jumlah_Dipinjam)
                           VALUES ('$no_surat', '$id_krj', '$kd_brg', $jml)";
                if (!mysqli_query($conn, $sqlKrj)) throw new Exception(mysqli_error($conn));
            }

            mysqli_commit($conn);
            header("Location: index.php?msg=Pengajuan $no_surat berhasil disimpan ($status_akhir)!");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Gagal menyimpan: " . $e->getMessage();
        }
    }
}

renderHeader('Ajukan Peminjaman', 'pengajuan');
?>

<h1 class="page-title">Ajukan Peminjaman Ruangan & Fasilitas</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger small">
        <strong>Pengajuan Ditolak oleh Validasi Aturan Bisnis:</strong>
        <ul class="mb-0 mt-1">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST">
    <div class="ipb-box">
        <div class="ipb-box-title">1. Informasi Surat & Kegiatan</div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Nomor Surat</label>
                <input type="text" name="no_surat" class="form-control bg-light" value="<?= $no_surat_baru ?>" readonly>
            </div>
            <div class="col-md-8">
                <label class="form-label small fw-semibold">Pemohon (Pengurus Ormawa)</label>
                <input type="text" class="form-control bg-light" value="<?= $_SESSION['nama_lengkap'] ?> (<?= $_SESSION['info_ormawa'] ?>)" readonly>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Perihal Surat</label>
                <input type="text" name="perihal_surat" class="form-control" value="Permohonan peminjaman lokasi dan barang" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Nama Kegiatan</label>
                <input type="text" name="nama_kegiatan" class="form-control" placeholder="Contoh: Rapat Kerja Kabinet" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Estimasi Peserta</label>
                <input type="number" name="estimasi_peserta" class="form-control" min="1" placeholder="100" required>
            </div>
        </div>
    </div>

    <div class="ipb-box">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="ipb-box-title mb-0">2. Jadwal Sesi & Lokasi Ruangan (Minimal H-3)</div>
            <button type="button" class="btn btn-outline-ipb btn-sm" onclick="tambahSesi()">+ Tambah Sesi</button>
        </div>
        <div id="container-sesi">
            <div class="row g-2 mb-2 sesi-item align-items-end">
                <div class="col-md-4">
                    <label class="form-label small text-muted">Ruangan / Lokasi</label>
                    <select name="kode_lokasi[]" class="form-select form-select-sm" required>
                        <?php foreach ($lokasiList as $l): ?>
                            <option value="<?= $l['Kode_Lokasi'] ?>"><?= $l['Nama_Tempat'] ?> - <?= $l['Kawasan'] ?> (Kap: <?= $l['Kapasitas_Orang'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Tanggal Pelaksanaan</label>
                    <input type="date" name="tgl_pelaksanaan[]" class="form-control form-control-sm" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted">Jam Mulai</label>
                    <input type="time" name="jam_mulai[]" class="form-control form-control-sm" value="08:00" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small text-muted">Jam Selesai</label>
                    <input type="time" name="jam_selesai[]" class="form-control form-control-sm" value="10:00" required>
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="hapusBaris(this, 'sesi-item')">Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <div class="ipb-box">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="ipb-box-title mb-0">3. Keranjang Peminjaman Barang / Fasilitas</div>
            <button type="button" class="btn btn-outline-ipb btn-sm" onclick="tambahBarang()">+ Tambah Barang</button>
        </div>
        <div id="container-barang">
            <div class="row g-2 mb-2 barang-item align-items-end">
                <div class="col-md-7">
                    <label class="form-label small text-muted">Pilih Barang / Fasilitas</label>
                    <select name="kode_barang[]" class="form-select form-select-sm">
                        <option value="">-- Tidak Meminjam Barang --</option>
                        <?php foreach ($barangList as $b): ?>
                            <option value="<?= $b['Kode_Barang'] ?>"><?= $b['Nama_Barang'] ?> (Stok: <?= $b['Stok_Tersedia'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted">Jumlah Dipinjam</label>
                    <input type="number" name="jumlah_dipinjam[]" class="form-control form-control-sm" min="1" value="1">
                </div>
                <div class="col-md-1">
                    <button type="button" class="btn btn-outline-danger btn-sm w-100" onclick="hapusBaris(this, 'barang-item')">Hapus</button>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" name="aksi_submit" value="ajukan" class="btn btn-ipb px-4">Kirim Pengajuan</button>
        <button type="submit" name="aksi_submit" value="draf" class="btn btn-outline-ipb px-4">Simpan sebagai Draf</button>
        <a href="index.php" class="btn btn-link text-muted text-decoration-none">Batal</a>
    </div>
</form>

<script>
function tambahSesi() {
    const container = document.getElementById('container-sesi');
    container.appendChild(container.querySelector('.sesi-item').cloneNode(true));
}
function tambahBarang() {
    const container = document.getElementById('container-barang');
    const clone = container.querySelector('.barang-item').cloneNode(true);
    clone.querySelector('select').selectedIndex = 0;
    clone.querySelector('input').value = 1;
    container.appendChild(clone);
}
function hapusBaris(btn, className) {
    if (document.querySelectorAll('.' + className).length > 1) {
        btn.closest('.' + className).remove();
    }
}
</script>

<?php renderFooter(); ?>
