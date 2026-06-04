<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id_sewa = trim($_GET['id'] ?? '');
$nama_user = htmlspecialchars($_SESSION['user_nama']);
$error = '';

if (empty($id_sewa)) {
    header('Location: penyewaan.php');
    exit;
}

// Ambil data penyewaan saat ini
$stmt = mysqli_prepare($mysqli, "SELECT * FROM penyewaan WHERE id_sewa = ?");
mysqli_stmt_bind_param($stmt, 'i', $id_sewa);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$rental = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$rental) {
    header('Location: penyewaan.php');
    exit;
}

// Ambil data users untuk dropdown
$res_users = mysqli_query($mysqli, "SELECT id, nama, email FROM users ORDER BY nama ASC");
$users = mysqli_fetch_all($res_users, MYSQLI_ASSOC);

// Ambil data kendaraan untuk dropdown
$res_vehicles = mysqli_query($mysqli, "SELECT kode_unik_kendaraan, nama_kendaraan, harga_per_hari FROM kendaraan ORDER BY nama_kendaraan ASC");
$vehicles = mysqli_fetch_all($res_vehicles, MYSQLI_ASSOC);

// Format datetime untuk HTML datetime-local input (Y-m-d\TH:i)
$tgl_sewa_formatted = date('Y-m-d\TH:i', strtotime($rental['tanggal_sewa']));
$tgl_kembali_formatted = date('Y-m-d\TH:i', strtotime($rental['tanggal_kembali']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_user        = trim($_POST['id_user'] ?? '');
    $kode_kendaraan = trim($_POST['kode_unik_kendaraan'] ?? '');
    $tanggal_sewa   = trim($_POST['tanggal_sewa'] ?? '');
    $tanggal_kembali= trim($_POST['tanggal_kembali'] ?? '');
    $status         = trim($_POST['status'] ?? 'booking');

    if (empty($id_user) || empty($kode_kendaraan) || empty($tanggal_sewa) || empty($tanggal_kembali)) {
        $error = 'Semua field wajib diisi.';
    } elseif (strtotime($tanggal_kembali) < strtotime($tanggal_sewa)) {
        $error = 'Tanggal kembali tidak boleh mendahului tanggal sewa.';
    } else {
        // Ambil harga per hari dari kendaraan terpilih
        $stmt_harga = mysqli_prepare($mysqli, "SELECT harga_per_hari FROM kendaraan WHERE kode_unik_kendaraan = ?");
        mysqli_stmt_bind_param($stmt_harga, 's', $kode_kendaraan);
        mysqli_stmt_execute($stmt_harga);
        mysqli_stmt_bind_result($stmt_harga, $harga_per_hari);
        mysqli_stmt_fetch($stmt_harga);
        mysqli_stmt_close($stmt_harga);

        if (!$harga_per_hari) {
            $error = 'Kendaraan tidak ditemukan.';
        } else {
            // Hitung total biaya
            $tgl_sewa_ts = strtotime($tanggal_sewa);
            $tgl_kembali_ts = strtotime($tanggal_kembali);
            
            $selisih_detik = $tgl_kembali_ts - $tgl_sewa_ts;
            $hari = ceil($selisih_detik / (60 * 60 * 24));
            
            if ($hari <= 0) {
                $hari = 1;
            }
            
            $total_biaya = $hari * $harga_per_hari;

            // Simpan perubahan ke database
            $upd = mysqli_prepare($mysqli, "UPDATE penyewaan SET id_user = ?, kode_unik_kendaraan = ?, tanggal_sewa = ?, tanggal_kembali = ?, total_biaya = ?, status = ? WHERE id_sewa = ?");
            mysqli_stmt_bind_param($upd, 'iissssi', $id_user, $kode_kendaraan, $tanggal_sewa, $tanggal_kembali, $total_biaya, $status, $id_sewa);

            if (mysqli_stmt_execute($upd)) {
                header('Location: penyewaan.php?msg=updated');
                exit;
            } else {
                $error = 'Gagal menyimpan perubahan: ' . mysqli_error($mysqli);
            }
            mysqli_stmt_close($upd);
        }
    }
    
    // Simpan isian form jika error terjadi agar user tidak mengetik ulang
    $rental['id_user'] = $id_user;
    $rental['kode_unik_kendaraan'] = $kode_kendaraan;
    $tgl_sewa_formatted = $tanggal_sewa;
    $tgl_kembali_formatted = $tanggal_kembali;
    $rental['status'] = $status;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Edit Penyewaan — FTrans</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid position-relative d-flex p-0">
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" role="status"><span class="sr-only">Loading...</span></div>
        </div>

        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="dashboard.php" class="navbar-brand mx-4 mb-3"><h3 class="text-primary"><i class="fa fa-car me-2"></i>FTrans</h3></a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold avatar-circle"><?= strtoupper(substr($nama_user, 0, 1)) ?></div>
                    </div>
                    <div class="ms-3">
                        <h6 class="mb-0 text-white"><?= $nama_user ?></h6>
                        <span>Operator</span>
                    </div>
                </div>
                <div class="navbar-nav w-100">
                    <a href="dashboard.php" class="nav-item nav-link <?= (basename($_SERVER['PHP_SELF']) == 'dashboard.php' || basename($_SERVER['PHP_SELF']) == 'add.php' || basename($_SERVER['PHP_SELF']) == 'edit.php') ? 'active' : '' ?>"><i class="fa fa-car me-2"></i>Data Kendaraan</a>
                    <a href="penyewaan.php" class="nav-item nav-link <?= (basename($_SERVER['PHP_SELF']) == 'penyewaan.php' || basename($_SERVER['PHP_SELF']) == 'tambah_penyewaan.php' || basename($_SERVER['PHP_SELF']) == 'edit_penyewaan.php') ? 'active' : '' ?>"><i class="fa fa-handshake me-2"></i>Penyewaan</a>
                    <a href="profile.php" class="nav-item nav-link <?= (basename($_SERVER['PHP_SELF']) == 'profile.php') ? 'active' : '' ?>"><i class="fa fa-user me-2"></i>My Profile</a>
                    <a href="logout.php" class="nav-item nav-link text-danger"><i class="fa fa-sign-out-alt me-2"></i>Logout</a>
                </div>
            </nav>
        </div>

        <div class="content">
            <nav class="navbar navbar-expand bg-secondary navbar-dark sticky-top px-4 py-0">
                <a href="#" class="sidebar-toggler flex-shrink-0 text-decoration-none"><i class="fa fa-bars text-primary"></i></a>
            </nav>

            <div class="container-fluid pt-4 px-4">
                <div class="row g-4">
                    <div class="col-sm-12 col-xl-8">
                        <div class="bg-secondary rounded h-100 p-4">
                            <h6 class="mb-4 text-white fs-5"><i class="fa fa-edit me-2 text-primary"></i>Edit Transaksi Penyewaan</h6>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger bg-dark border-0 text-danger small">⚠ <?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>

                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label text-white">Nama Penyewa (User) *</label>
                                    <select name="id_user" class="form-select bg-dark border-secondary text-white" required>
                                        <?php foreach ($users as $u): ?>
                                            <option value="<?= $u['id'] ?>" <?= ($rental['id_user'] == $u['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($u['nama']) ?> (<?= htmlspecialchars($u['email']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white">Kendaraan *</label>
                                    <select name="kode_unik_kendaraan" id="kode_unik_kendaraan" class="form-select bg-dark border-secondary text-white" required>
                                        <?php foreach ($vehicles as $v): ?>
                                            <option value="<?= $v['kode_unik_kendaraan'] ?>" data-harga="<?= $v['harga_per_hari'] ?>" <?= ($rental['kode_unik_kendaraan'] == $v['kode_unik_kendaraan']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($v['nama_kendaraan']) ?> - Rp <?= number_format($v['harga_per_hari'], 0, ',', '.') ?>/hari (Kode: <?= htmlspecialchars($v['kode_unik_kendaraan']) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label text-white">Tanggal Sewa *</label>
                                        <input type="datetime-local" name="tanggal_sewa" id="tanggal_sewa" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($tgl_sewa_formatted) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label text-white">Tanggal Kembali *</label>
                                        <input type="datetime-local" name="tanggal_kembali" id="tanggal_kembali" class="form-control bg-dark border-secondary text-white" value="<?= htmlspecialchars($tgl_kembali_formatted) ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-white">Status *</label>
                                    <select name="status" class="form-select bg-dark border-secondary text-white" required>
                                        <option value="booking" <?= ($rental['status'] === 'booking') ? 'selected' : '' ?>>Booking</option>
                                        <option value="sedang_disewa" <?= ($rental['status'] === 'sedang_disewa') ? 'selected' : '' ?>>Sedang Disewa</option>
                                        <option value="selesai" <?= ($rental['status'] === 'selesai') ? 'selected' : '' ?>>Selesai</option>
                                        <option value="dibatalkan" <?= ($rental['status'] === 'dibatalkan') ? 'selected' : '' ?>>Dibatalkan</option>
                                    </select>
                                </div>
                                
                                <div class="bg-dark rounded p-3 mb-4 border border-secondary text-white">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0 text-white">Total Biaya Rental Terhitung</h6>
                                            <small class="text-muted">Diperbarui otomatis jika tanggal / kendaraan diubah</small>
                                        </div>
                                        <div class="text-end">
                                            <h4 class="mb-0 text-primary" id="estimasi_biaya">Rp <?= number_format($rental['total_biaya'], 0, ',', '.') ?></h4>
                                            <small class="text-info" id="estimasi_hari">0 Hari</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-info text-white"><i class="fa fa-save me-1"></i> Simpan Perubahan</button>
                                    <a href="penyewaan.php" class="btn btn-dark">Batal</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(window).on('load', function () { setTimeout(function () { if ($('#spinner').length > 0) { $('#spinner').removeClass('show'); } }, 100); });
        $('.sidebar-toggler').click(function () { $('.sidebar, .content').toggleClass("open"); return false; });

        // Hitung estimasi harga realtime dengan JS
        function updateEstimasi() {
            var vehicleSelect = document.getElementById('kode_unik_kendaraan');
            var selectedOption = vehicleSelect.options[vehicleSelect.selectedIndex];
            var hargaPerHari = selectedOption ? parseFloat(selectedOption.getAttribute('data-harga')) : 0;
            
            var tglSewaVal = document.getElementById('tanggal_sewa').value;
            var tglKembaliVal = document.getElementById('tanggal_kembali').value;
            
            if (hargaPerHari > 0 && tglSewaVal && tglKembaliVal) {
                var tglSewa = new Date(tglSewaVal);
                var tglKembali = new Date(tglKembaliVal);
                
                if (tglKembali >= tglSewa) {
                    var diffTime = Math.abs(tglKembali - tglSewa);
                    var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                    if (diffDays <= 0) diffDays = 1;
                    
                    var total = diffDays * hargaPerHari;
                    document.getElementById('estimasi_biaya').innerText = 'Rp ' + total.toLocaleString('id-ID');
                    document.getElementById('estimasi_hari').innerText = diffDays + ' Hari';
                } else {
                    document.getElementById('estimasi_biaya').innerText = 'Input Tanggal Salah';
                    document.getElementById('estimasi_hari').innerText = '0 Hari';
                }
            } else {
                document.getElementById('estimasi_biaya').innerText = 'Rp 0';
                document.getElementById('estimasi_hari').innerText = '0 Hari';
            }
        }

        document.getElementById('kode_unik_kendaraan').addEventListener('change', updateEstimasi);
        document.getElementById('tanggal_sewa').addEventListener('change', updateEstimasi);
        document.getElementById('tanggal_kembali').addEventListener('change', updateEstimasi);
        
        // Jalankan sekali saat load
        updateEstimasi();
    </script>
</body>
</html>
