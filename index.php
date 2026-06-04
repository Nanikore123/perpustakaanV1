<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "perpustakaanV1");
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// AUTH: Login & Logout
if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ? AND password = ?");
    mysqli_stmt_bind_param($stmt, "ss", $username, $password);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    if ($user) {
        $_SESSION['user'] = $user;
        header('Location: index.php');
        exit;
    } else {
        $login_error = "Username atau password salah";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

// Wajib login untuk akses halaman lain
if (!isset($_SESSION['user'])) {
    showLoginPage(isset($login_error) ? $login_error : null);
    exit;
}

$currentUser = $_SESSION['user'];
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

if (isset($_POST['tambah_buku'])) {
    $judul    = trim($_POST['judul']);
    $penulis  = trim($_POST['penulis']);
    $penerbit = trim($_POST['penerbit']);
    $tahun    = (int) $_POST['tahun'];
    $stok     = (int) $_POST['stok'];

    if ($judul !== '' && $stok >= 0) {
        $stmt = mysqli_prepare($conn,
            "INSERT INTO buku (judul, penulis, penerbit, tahun, stok) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssii", $judul, $penulis, $penerbit, $tahun, $stok);
        mysqli_stmt_execute($stmt);
        header('Location: index.php?page=buku');
        exit;
    } else {
        $buku_error = "Judul dan stok tidak boleh kosong.";
    }
}

if (isset($_POST['update_buku'])) {
    $id      = (int) $_POST['id'];
    $judul   = trim($_POST['judul']);
    $penulis = trim($_POST['penulis']);
    $stok    = (int) $_POST['stok'];

    $stmt = mysqli_prepare($conn,
        "UPDATE buku SET judul=?, penulis=?, stok=? WHERE id_buku=?");
    mysqli_stmt_bind_param($stmt, "ssii", $judul, $penulis, $stok, $id);
    mysqli_stmt_execute($stmt);
    header('Location: index.php?page=buku');
    exit;
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    $stmt = mysqli_prepare($conn, "DELETE FROM buku WHERE id_buku=?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    header('Location: index.php?page=buku');
    exit;
}

$pinjam_msg = '';
if (isset($_POST['pinjam'])) {
    $id_anggota = (int) $_POST['anggota'];
    $id_buku    = (int) $_POST['buku'];
    $tanggal    = date('Y-m-d');

    // Cek anggota
    $stmt = mysqli_prepare($conn, "SELECT * FROM anggota WHERE id_anggota=?");
    mysqli_stmt_bind_param($stmt, "i", $id_anggota);
    mysqli_stmt_execute($stmt);
    $anggota = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$anggota) {
        $pinjam_msg = "error:Anggota tidak ditemukan";
    } elseif ($anggota['status'] !== 'aktif') {
        $pinjam_msg = "error:Anggota tidak aktif";
    } else {
        // Cek stok buku
        $stmt2 = mysqli_prepare($conn, "SELECT * FROM buku WHERE id_buku=?");
        mysqli_stmt_bind_param($stmt2, "i", $id_buku);
        mysqli_stmt_execute($stmt2);
        $buku = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));

        if (!$buku) {
            $pinjam_msg = "error:Buku tidak ditemukan";
        } elseif ($buku['stok'] <= 0) {
            $pinjam_msg = "error:Stok buku habis";
        } else {
            // Simpan peminjaman
            $stmt3 = mysqli_prepare($conn,
                "INSERT INTO peminjaman (id_anggota, id_buku, tanggal_pinjam, tanggal_kembali, status, denda)
                 VALUES (?, ?, ?, NULL, 'dipinjam', 0)");
            mysqli_stmt_bind_param($stmt3, "iis", $id_anggota, $id_buku, $tanggal);
            mysqli_stmt_execute($stmt3);

            // Kurangi stok buku
            $stmt4 = mysqli_prepare($conn, "UPDATE buku SET stok = stok - 1 WHERE id_buku=?");
            mysqli_stmt_bind_param($stmt4, "i", $id_buku);
            mysqli_stmt_execute($stmt4);

            $pinjam_msg = "success:Peminjaman berhasil";
        }
    }
}

$kembali_msg = '';
if (isset($_GET['kembali'])) {
    $id_pinjam      = (int) $_GET['kembali'];
    $tanggal_kembali = date('Y-m-d');

    $stmt = mysqli_prepare($conn,
        "SELECT p.*, b.id_buku FROM peminjaman p
         JOIN buku b ON p.id_buku = b.id_buku
         WHERE p.id_pinjam=? AND p.status='dipinjam'");
    mysqli_stmt_bind_param($stmt, "i", $id_pinjam);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if ($data) {
        $tgl_pinjam  = strtotime($data['tanggal_pinjam']);
        $tgl_kembali = strtotime($tanggal_kembali);
        $selisih     = (int) (($tgl_kembali - $tgl_pinjam) / (60 * 60 * 24));

        // Hitung denda: Rp1.000 per hari jika > 7 hari
        $denda = ($selisih > 7) ? ($selisih - 7) * 1000 : 0;

        $stmt2 = mysqli_prepare($conn,
            "UPDATE peminjaman SET tanggal_kembali=?, status='kembali', denda=? WHERE id_pinjam=?");
        mysqli_stmt_bind_param($stmt2, "sii", $tanggal_kembali, $denda, $id_pinjam);
        mysqli_stmt_execute($stmt2);

        // Tambah stok buku kembali
        $stmt3 = mysqli_prepare($conn, "UPDATE buku SET stok = stok + 1 WHERE id_buku=?");
        mysqli_stmt_bind_param($stmt3, "i", $data['id_buku']);
        mysqli_stmt_execute($stmt3);

        $kembali_msg = "success:Buku dikembalikan. Denda: Rp" . number_format($denda, 0, ',', '.');
    } else {
        $kembali_msg = "error:Data peminjaman tidak ditemukan atau sudah dikembalikan.";
    }

    header("Location: index.php?page=data_pinjam&msg=" . urlencode($kembali_msg));
    exit;
}

// RENDER HTML
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Sistem Perpustakaan Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-4">
    <span class="navbar-brand fw-bold">📚 Perpustakaan Digital</span>
    <div class="ms-auto d-flex align-items-center gap-3">
        <span class="text-white-50 small">
            Login sebagai: <strong class="text-white"><?= htmlspecialchars($currentUser['username']) ?></strong>
            (<?= htmlspecialchars($currentUser['role']) ?>)
        </span>
        <a href="index.php?logout" class="btn btn-outline-light btn-sm">Logout</a>
    </div>
</nav>

<div class="container mt-4">

    <div class="mb-3 d-flex gap-2 flex-wrap">
        <a href="index.php" class="btn btn-secondary btn-sm">Dashboard</a>
        <a href="index.php?page=buku" class="btn btn-primary btn-sm">Data Buku</a>
        <a href="index.php?page=anggota" class="btn btn-info btn-sm text-white">Data Anggota</a>
        <a href="index.php?page=pinjam" class="btn btn-success btn-sm">Peminjaman</a>
        <a href="index.php?page=data_pinjam" class="btn btn-warning btn-sm">Data Peminjaman</a>
    </div>

    <?php

    // DASHBOARD
    if ($page === 'dashboard') {
        $total_buku    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM buku"))['c'];
        $total_anggota = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM anggota"))['c'];
        $total_pinjam  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM peminjaman WHERE status='dipinjam'"))['c'];
        ?>
        <h4 class="mb-3">Dashboard</h4>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="card text-white bg-primary">
                    <div class="card-body">
                        <h5 class="card-title">Total Buku</h5>
                        <p class="display-6 mb-0"><?= $total_buku ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-success">
                    <div class="card-body">
                        <h5 class="card-title">Total Anggota</h5>
                        <p class="display-6 mb-0"><?= $total_anggota ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-white bg-warning">
                    <div class="card-body">
                        <h5 class="card-title">Sedang Dipinjam</h5>
                        <p class="display-6 mb-0"><?= $total_pinjam ?></p>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    // DATA BUKU
    elseif ($page === 'buku') {
        $data_buku = mysqli_query($conn, "SELECT * FROM buku ORDER BY id_buku");
        ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4>Data Buku</h4>
            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahBuku">
                + Tambah Buku
            </button>
        </div>

        <?php if (isset($buku_error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($buku_error) ?></div>
        <?php endif; ?>

        <table class="table table-bordered table-hover table-sm">
            <thead class="table-dark">
                <tr>
                    <th>No</th><th>Judul</th><th>Penulis</th><th>Penerbit</th>
                    <th>Tahun</th><th>Stok</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($b = mysqli_fetch_assoc($data_buku)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($b['judul']) ?></td>
                    <td><?= htmlspecialchars($b['penulis']) ?></td>
                    <td><?= htmlspecialchars($b['penerbit']) ?></td>
                    <td><?= $b['tahun'] ?></td>
                    <td>
                        <span class="badge <?= $b['stok'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                            <?= $b['stok'] ?>
                        </span>
                    </td>
                    <td>
                        <button class="btn btn-warning btn-sm"
                            data-bs-toggle="modal" data-bs-target="#editBuku<?= $b['id_buku'] ?>">Edit</button>
                        <a href="index.php?page=buku&hapus=<?= $b['id_buku'] ?>"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Hapus buku ini?')">Hapus</a>
                    </td>
                </tr>

                <!-- Modal Edit Buku -->
                <div class="modal fade" id="editBuku<?= $b['id_buku'] ?>">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header"><h5>Edit Buku</h5></div>
                            <form method="POST">
                                <div class="modal-body">
                                    <input type="hidden" name="id" value="<?= $b['id_buku'] ?>">
                                    <input type="text" name="judul" class="form-control mb-2"
                                        value="<?= htmlspecialchars($b['judul']) ?>" required>
                                    <input type="text" name="penulis" class="form-control mb-2"
                                        value="<?= htmlspecialchars($b['penulis']) ?>">
                                    <input type="number" name="stok" class="form-control mb-2"
                                        value="<?= $b['stok'] ?>" min="0" required>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" name="update_buku" class="btn btn-primary">Update</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Modal Tambah Buku -->
        <div class="modal fade" id="modalTambahBuku">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5>Tambah Buku Baru</h5></div>
                    <form method="POST">
                        <div class="modal-body">
                            <input type="text" name="judul" class="form-control mb-2" placeholder="Judul Buku" required>
                            <input type="text" name="penulis" class="form-control mb-2" placeholder="Penulis">
                            <input type="text" name="penerbit" class="form-control mb-2" placeholder="Penerbit">
                            <input type="number" name="tahun" class="form-control mb-2" placeholder="Tahun Terbit">
                            <input type="number" name="stok" class="form-control mb-2" placeholder="Stok" min="0" required>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" name="tambah_buku" class="btn btn-success">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }

    // DATA ANGGOTA
    elseif ($page === 'anggota') {
        $data_anggota = mysqli_query($conn, "SELECT * FROM anggota ORDER BY id_anggota");
        ?>
        <h4 class="mb-3">Data Anggota</h4>
        <table class="table table-bordered table-hover table-sm">
            <thead class="table-dark">
                <tr><th>No</th><th>Nama</th><th>Alamat</th><th>Telepon</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($a = mysqli_fetch_assoc($data_anggota)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($a['nama']) ?></td>
                    <td><?= htmlspecialchars($a['alamat']) ?></td>
                    <td><?= htmlspecialchars($a['telepon']) ?></td>
                    <td>
                        <span class="badge <?= $a['status'] === 'aktif' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= htmlspecialchars($a['status']) ?>
                        </span>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php
    }

    // FORM PEMINJAMAN
    elseif ($page === 'pinjam') {
        // Hanya tampilkan anggota aktif di dropdown
        $list_anggota = mysqli_query($conn, "SELECT * FROM anggota WHERE status='aktif' ORDER BY nama");
        $list_buku    = mysqli_query($conn, "SELECT * FROM buku WHERE stok > 0 ORDER BY judul");

        // Tampilkan pesan hasil proses jika ada
        if ($pinjam_msg) {
            [$type, $text] = explode(':', $pinjam_msg, 2);
            $alertClass = ($type === 'success') ? 'alert-success' : 'alert-danger';
            echo "<div class=\"alert $alertClass\">$text</div>";
        }
        ?>
        <h4 class="mb-3">Form Peminjaman Buku</h4>
        <div class="card" style="max-width:500px">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Anggota (Aktif)</label>
                        <select name="anggota" class="form-select" required>
                            <option value="">-- Pilih Anggota --</option>
                            <?php while ($a = mysqli_fetch_assoc($list_anggota)): ?>
                                <option value="<?= $a['id_anggota'] ?>">
                                    <?= htmlspecialchars($a['nama']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Buku (Tersedia)</label>
                        <select name="buku" class="form-select" required>
                            <option value="">-- Pilih Buku --</option>
                            <?php while ($b = mysqli_fetch_assoc($list_buku)): ?>
                                <option value="<?= $b['id_buku'] ?>">
                                    <?= htmlspecialchars($b['judul']) ?> (Stok: <?= $b['stok'] ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" name="pinjam" class="btn btn-success w-100">
                        Proses Peminjaman
                    </button>
                </form>
            </div>
        </div>
        <?php
    }

    // DATA PEMINJAMAN
    elseif ($page === 'data_pinjam') {
        $data_pinjam = mysqli_query($conn,
            "SELECT p.*, a.nama AS nama_anggota, b.judul AS judul_buku
             FROM peminjaman p
             JOIN anggota a ON p.id_anggota = a.id_anggota
             JOIN buku b ON p.id_buku = b.id_buku
             ORDER BY p.id_pinjam DESC"
        );

        // Tampilkan pesan pengembalian jika ada
        if (isset($_GET['msg'])) {
            $msg = urldecode($_GET['msg']);
            [$type, $text] = explode(':', $msg, 2);
            $alertClass = ($type === 'success') ? 'alert-success' : 'alert-danger';
            echo "<div class=\"alert $alertClass\">$text</div>";
        }
        ?>
        <h4 class="mb-3">Data Peminjaman</h4>
        <table class="table table-bordered table-hover table-sm">
            <thead class="table-dark">
                <tr>
                    <th>No</th><th>Anggota</th><th>Buku</th>
                    <th>Tgl Pinjam</th><th>Tgl Kembali</th>
                    <th>Status</th><th>Denda</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($d = mysqli_fetch_assoc($data_pinjam)): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= htmlspecialchars($d['nama_anggota']) ?></td>
                    <td><?= htmlspecialchars($d['judul_buku']) ?></td>
                    <td><?= $d['tanggal_pinjam'] ?></td>
                    <td><?= $d['tanggal_kembali'] ?? '-' ?></td>
                    <td>
                        <span class="badge <?= $d['status'] === 'dipinjam' ? 'bg-warning text-dark' : 'bg-success' ?>">
                            <?= htmlspecialchars($d['status']) ?>
                        </span>
                    </td>
                    <td>Rp <?= number_format($d['denda'], 0, ',', '.') ?></td>
                    <td>
                        <?php if ($d['status'] === 'dipinjam'): ?>
                            <a href="index.php?page=data_pinjam&kembali=<?= $d['id_pinjam'] ?>"
                                class="btn btn-primary btn-sm"
                                onclick="return confirm('Konfirmasi pengembalian buku ini?')">
                                Kembalikan
                            </a>
                        <?php else: ?>
                            <span class="text-muted small">Selesai</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php
    }

    ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php

function showLoginPage(?string $error = null): void {
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login – Perpustakaan Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container d-flex justify-content-center align-items-center" style="min-height:100vh">
    <div class="card shadow" style="width:360px">
        <div class="card-body p-4">
            <h4 class="text-center mb-4">📚 Perpustakaan Digital</h4>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" name="login" class="btn btn-dark w-100">Login</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
<?php
}