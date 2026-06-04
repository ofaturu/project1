<?php
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$nama_user = htmlspecialchars($_SESSION['user_nama']);

// Menangkap keyword pencarian dari URL
$search = trim($_GET['search'] ?? '');

if (!empty($search)) {
    // Logika Search: mencari berdasarkan nama user, nama kendaraan, atau status
    $search_param = "%" . $search . "%";
    
    $stmt = mysqli_prepare($mysqli, "
        SELECT p.*, u.nama AS nama_user, k.nama_kendaraan, k.gambar, k.harga_per_hari
        FROM penyewaan p
        LEFT JOIN users u ON p.id_user = u.id
        LEFT JOIN kendaraan k ON p.kode_unik_kendaraan = k.kode_unik_kendaraan
        WHERE u.nama LIKE ? OR k.nama_kendaraan LIKE ? OR p.status LIKE ? OR p.kode_unik_kendaraan LIKE ?
        ORDER BY p.id_sewa DESC
    ");
    mysqli_stmt_bind_param($stmt, 'ssss', $search_param, $search_param, $search_param, $search_param);
    mysqli_stmt_execute($stmt);
    
    $result = mysqli_stmt_get_result($stmt);
    $rentals = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
} else {
    // Tampilkan semua data
    $result = mysqli_query($mysqli, "
        SELECT p.*, u.nama AS nama_user, k.nama_kendaraan, k.gambar, k.harga_per_hari
        FROM penyewaan p
        LEFT JOIN users u ON p.id_user = u.id
        LEFT JOIN kendaraan k ON p.kode_unik_kendaraan = k.kode_unik_kendaraan
        ORDER BY p.id_sewa DESC
    ");
    $rentals = mysqli_fetch_all($result, MYSQLI_ASSOC);
}

$total = count($rentals);
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Penyewaan Kendaraan — FTrans</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid position-relative d-flex p-0">
        <div id="spinner" class="show bg-dark position-fixed translate-middle w-100 vh-100 top-50 start-50 d-flex align-items-center justify-content-center">
            <div class="spinner-border text-primary" role="status">
                <span class="sr-only">Loading..</span>
            </div>
        </div>

        <div class="sidebar pe-4 pb-3">
            <nav class="navbar bg-secondary navbar-dark">
                <a href="dashboard.php" class="navbar-brand mx-4 mb-3">
                    <h3 class="text-primary"><i class="fa fa-car me-2"></i>FTrans</h3>
                </a>
                <div class="d-flex align-items-center ms-4 mb-4">
                    <div class="position-relative">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center text-white fw-bold avatar-circle">
                            <?= strtoupper(substr($nama_user, 0, 1)) ?>
                        </div>
                        <div class="bg-success rounded-circle border border-2 border-white position-absolute end-0 bottom-0 p-1"></div>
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
                <a href="#" class="sidebar-toggler flex-shrink-0 text-decoration-none">
                    <i class="fa fa-bars text-primary"></i>
                </a>
                <div class="navbar-nav align-items-center ms-auto">
                    <div class="nav-item dropdown">
                        <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                            <span class="d-none d-lg-inline-flex fw-bold text-white"><?= $nama_user ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end bg-secondary border-0 rounded-0 rounded-bottom m-0">
                            <a href="profile.php" class="dropdown-item">My Profile</a>
                            <a href="logout.php" class="dropdown-item text-danger">Log Out</a>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="container-fluid pt-4 px-4">
                <?php if ($msg === 'added'): ?>
                    <div class="alert alert-success bg-secondary border-0 text-success">✓ Data penyewaan berhasil ditambahkan.</div>
                <?php elseif ($msg === 'updated'): ?>
                    <div class="alert alert-success bg-secondary border-0 text-success">✓ Data penyewaan berhasil diperbarui.</div>
                <?php elseif ($msg === 'deleted'): ?>
                    <div class="alert alert-danger bg-secondary border-0 text-danger">🗑 Data penyewaan berhasil dihapus.</div>
                <?php endif; ?>

                <div class="col-12">
                    <div class="bg-secondary rounded h-100 p-4">
                        
                        <div class="d-flex flex-column flex-md-row align-items-center justify-content-between mb-4 gap-3">
                            <h6 class="mb-0 text-white fs-5"><i class="fa fa-handshake me-2 text-primary"></i>Daftar Penyewaan Kendaraan</h6>
                            
                            <div class="d-flex gap-2 w-100 w-md-auto justify-content-end">
                                <form action="penyewaan.php" method="GET" class="d-flex">
                                    <input type="text" name="search" class="form-control form-control-sm bg-dark border-secondary text-white me-2 search-input-width" placeholder="Cari penyewa, kendaraan, status..." value="<?= htmlspecialchars($search) ?>">
                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i></button>
                                    
                                    <?php if(!empty($search)): ?>
                                        <a href="penyewaan.php" class="btn btn-danger btn-sm ms-1" title="Reset Pencarian"><i class="fa fa-times"></i></a>
                                    <?php endif; ?>
                                </form>

                                <a href="tambah_penyewaan.php" class="btn btn-primary btn-sm text-nowrap"><i class="fa fa-plus me-1"></i> Tambah Penyewaan</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table text-start align-middle table-bordered table-hover mb-0">
                                <thead>
                                    <tr class="text-white">
                                        <th scope="col">No</th>
                                        <th scope="col">Nama Penyewa</th>
                                        <th scope="col">Kendaraan</th>
                                        <th scope="col">Tanggal Sewa</th>
                                        <th scope="col">Tanggal Kembali</th>
                                        <th scope="col">Total Biaya</th>
                                        <th scope="col">Status</th>
                                        <th scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($total > 0): ?>
                                        <?php foreach ($rentals as $i => $r): ?>
                                        <tr>
                                            <td class="text-white"><?= $i + 1 ?></td>
                                            <td class="text-white fw-bold">
                                                <?= htmlspecialchars($r['nama_user'] ?? 'User Tidak Dikenal (ID: ' . $r['id_user'] . ')') ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <?php if (!empty($r['gambar']) && file_exists('uploads/' . $r['gambar'])): ?>
                                                        <img src="uploads/<?= htmlspecialchars($r['gambar']) ?>" alt="Kendaraan" class="rounded border border-secondary me-2 vehicle-img-mini">
                                                    <?php endif; ?>
                                                    <div>
                                                        <span class="text-white fw-bold d-block"><?= htmlspecialchars($r['nama_kendaraan'] ?? 'Kendaraan Terhapus') ?></span>
                                                        <span class="badge bg-dark text-warning border border-warning px-2 py-0.5 font-xs">Kode: <?= htmlspecialchars($r['kode_unik_kendaraan']) ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-white"><?= date('d M Y H:i', strtotime($r['tanggal_sewa'])) ?></td>
                                            <td class="text-white"><?= date('d M Y H:i', strtotime($r['tanggal_kembali'])) ?></td>
                                            <td class="text-white fw-bold">
                                                <?= $r['total_biaya'] !== null ? 'Rp ' . number_format($r['total_biaya'], 0, ',', '.') : '-' ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status = $r['status'];
                                                $badge_class = 'bg-secondary';
                                                $status_label = ucfirst($status);
                                                
                                                if ($status === 'booking') {
                                                    $badge_class = 'bg-warning text-dark';
                                                    $status_label = 'Booking';
                                                } elseif ($status === 'sedang_disewa') {
                                                    $badge_class = 'bg-info text-dark';
                                                    $status_label = 'Sedang Disewa';
                                                } elseif ($status === 'selesai') {
                                                    $badge_class = 'bg-success text-white';
                                                    $status_label = 'Selesai';
                                                } elseif ($status === 'dibatalkan') {
                                                    $badge_class = 'bg-danger text-white';
                                                    $status_label = 'Dibatalkan';
                                                }
                                                ?>
                                                <span class="badge <?= $badge_class ?> px-2 py-1.5"><?= $status_label ?></span>
                                            </td>
                                            <td>
                                                <a class="btn btn-sm btn-info me-1" href="edit_penyewaan.php?id=<?= urlencode($r['id_sewa']) ?>"><i class="fa fa-edit me-1"></i>Edit</a>
                                                <a class="btn btn-sm btn-primary" href="delete_penyewaan.php?id=<?= urlencode($r['id_sewa']) ?>" onclick="return confirm('Yakin hapus transaksi penyewaan ini?')"><i class="fa fa-trash me-1"></i>Hapus</a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4 text-muted">
                                                <?php if(!empty($search)): ?>
                                                    Data penyewaan dengan kata kunci "<b><?= htmlspecialchars($search) ?></b>" tidak ditemukan.
                                                <?php else: ?>
                                                    Belum ada data penyewaan.
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="container-fluid pt-4 px-4 mt-auto">
                <div class="bg-secondary rounded-top p-4">
                    <div class="row">
                        <div class="col-12 col-sm-6 text-center text-sm-start">
                            &copy; <a href="#" class="text-primary text-decoration-none">FTrans Management</a>, All Right Reserved. 
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.4.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        $(window).on('load', function () {
            setTimeout(function () {
                if ($('#spinner').length > 0) {
                    $('#spinner').removeClass('show');
                }
            }, 100);
        });
        $('.sidebar-toggler').click(function () {
            $('.sidebar, .content').toggleClass("open");
            return false;
        });
    </script>
</body>
</html>
