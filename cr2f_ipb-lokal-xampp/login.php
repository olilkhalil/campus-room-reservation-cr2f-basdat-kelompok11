<?php
require 'koneksi.php';

if (isset($_SESSION['id_pengguna'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $sandi = mysqli_real_escape_string($conn, $_POST['sandi']);

    $q = mysqli_query($conn, "SELECT * FROM AKUN_PENGGUNA WHERE Email_SSO_Kampus = '$email' AND Kata_Sandi = '$sandi'");
    if ($user = mysqli_fetch_assoc($q)) {
        $id = $user['ID_Pengguna'];
        $_SESSION['id_pengguna'] = $id;
        $_SESSION['nama_lengkap'] = $user['Nama_Lengkap'];
        $_SESSION['email'] = $user['Email_SSO_Kampus'];

        $qPimp = mysqli_query($conn, "SELECT * FROM PIMPINAN_KAMPUS WHERE ID_Pengguna = '$id'");
        if ($pimp = mysqli_fetch_assoc($qPimp)) {
            $_SESSION['role'] = 'pimpinan';
            $_SESSION['jabatan'] = $pimp['Jabatan_Struktural'];
            $_SESSION['nip'] = $pimp['NIP'];
            header("Location: index.php");
            exit;
        }

        $qMhs = mysqli_query($conn, "
            SELECT m.*, k.ID_Ormawa, k.ID_Biro, k.ID_Kepengurusan, k.Jabatan_Ormawa, b.Nama_Biro, o.Nama_Kabinet 
            FROM MAHASISWA m
            LEFT JOIN KEPENGURUSAN k ON m.ID_Pengguna = k.ID_Pengguna
            LEFT JOIN BIRO_DEPARTEMEN b ON k.ID_Ormawa = b.ID_Ormawa AND k.ID_Biro = b.ID_Biro
            LEFT JOIN ORMAWA_EKSEKUTIF_PKU o ON k.ID_Ormawa = o.ID_Ormawa
            WHERE m.ID_Pengguna = '$id'
        ");
        if ($mhs = mysqli_fetch_assoc($qMhs)) {
            $_SESSION['role'] = 'mahasiswa';
            $_SESSION['nim'] = $mhs['NIM'];
            $_SESSION['id_ormawa'] = $mhs['ID_Ormawa'];
            $_SESSION['id_biro'] = $mhs['ID_Biro'];
            $_SESSION['id_kepengurusan'] = $mhs['ID_Kepengurusan'];
            $_SESSION['info_ormawa'] = $mhs['ID_Kepengurusan'] 
                ? "{$mhs['Jabatan_Ormawa']} - {$mhs['Nama_Biro']} ({$mhs['Nama_Kabinet']})" 
                : "Mahasiswa Non-Pengurus";
            header("Location: index.php");
            exit;
        }
    } else {
        $error = "Email SSO Kampus atau Kata Sandi salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log in - CR2F IPB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f9fa; color: #1d2125; }
        .login-card { max-width: 420px; margin: 4.5rem auto; background: #fff; border: 1px solid #dee2e6; border-radius: 10px; padding: 2.25rem; }
        .ipb-logo { width: 48px; height: 48px; border-radius: 50%; background: #0f2c6f; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.9rem; border: 2px solid #2b59c3; }
        .btn-ipb { background-color: #0f2c6f; color: #fff; font-weight: 500; }
        .btn-ipb:hover { background-color: #1a4bb8; color: #fff; }
    </style>
</head>
<body>
<div class="container px-3">
    <div class="login-card">
        <div class="text-center mb-4">
            <img src="logo_ipb.png" alt="Logo IPB" class="mb-2" style="width: 54px; height: 54px; object-fit: contain;">
            <h4 class="fw-bold mb-0" style="color: #0f2c6f;">Welcome!</h4>
            <div class="text-muted small">Common Class Room - Room & Facility Reservation</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 small"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Email SSO Kampus</label>
                <input type="email" name="email" class="form-control" placeholder="nama@kampus.example" required>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Kata Sandi</label>
                <input type="password" name="sandi" class="form-control" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-ipb w-100 py-2">Log in</button>
        </form>

        <div class="mt-4 pt-3 border-top small text-muted">
            <div class="fw-semibold text-dark mb-1">Akun Demo (Script Insert):</div>
            <div>&bull; Mahasiswa: <code>andi@kampus.example</code> / <code>dummy_m001</code></div>
            <div>&bull; Verifikator: <code>ahmad@kampus.example</code> / <code>dummy_p001</code></div>
        </div>
    </div>
</div>
</body>
</html>
