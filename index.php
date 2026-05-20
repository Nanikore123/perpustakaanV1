<?php
session_start();

$conn = mysqli_connect("localhost", "root", "", "perpustakaanV1");

if (!$conn) {
    die("Koneksi gagal");
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// TAMBAH BUKU
if(isset($_POST['tambah_buku'])) {

    $judul = $_POST['judul'];
    $penulis = $_POST['penulis'];
    $penerbit = $_POST['penerbit'];
    $tahun = $_POST['tahun'];
    $stok = $_POST['stok'];

    if($judul != '' && $stok != '') {

        mysqli_query($conn, "INSERT INTO buku VALUES(
            NULL,
            '$judul',
            '$penulis',
            '$penerbit',
            '$tahun',
            '$stok'
        )");

        header('Location:index.php?page=buku');
    }
}

// UPDATE BUKU
if(isset($_POST['update_buku'])) {

    $id = $_POST['id'];
    $judul = $_POST['judul'];
    $penulis = $_POST['penulis'];
    $stok = $_POST['stok'];

    mysqli_query($conn, "UPDATE buku SET
        judul='$judul',
        penulis='$penulis',
        stok='$stok'
        WHERE id_buku='$id'
    ");

    header('Location:index.php?page=buku');
}

// HAPUS BUKU
if(isset($_GET['hapus'])) {

    $id = $_GET['hapus'];

    mysqli_query($conn, "DELETE FROM buku WHERE id_buku='$id'");

    header('Location:index.php?page=buku');
}

// PEMINJAMAN
if(isset($_POST['pinjam'])) {

    $anggota = $_POST['anggota'];
    $buku = $_POST['buku'];
    $tanggal = date('Y-m-d');

    $cek = mysqli_query($conn, "SELECT * FROM buku WHERE id_buku='$buku'");
    $data = mysqli_fetch_assoc($cek);

    if($data['stok'] > 0) {

        mysqli_query($conn, "INSERT INTO peminjaman VALUES(
            NULL,
            '$anggota',
            '$buku',
            '$tanggal',
            NULL,
            'dipinjam',
            0
        )");

        mysqli_query($conn, "UPDATE buku SET stok=stok-1 WHERE id_buku='$buku'");

        echo "<script>alert('Peminjaman berhasil')</script>";
    } else {
        echo "<script>alert('Stok habis')</script>";
    }
}

// PENGEMBALIAN
if(isset($_GET['kembali'])) {

    $id = $_GET['kembali'];
    $tanggal_kembali = date('Y-m-d');

    $data = mysqli_query($conn, "SELECT * FROM peminjaman WHERE id_pinjam='$id'");
    $d = mysqli_fetch_assoc($data);

    $tgl_pinjam = strtotime($d['tanggal_pinjam']);
    $tgl_kembali = strtotime($tanggal_kembali);

    $selisih = ($tgl_kembali - $tgl_pinjam) / (60*60*24);

    $denda = 0;

    if($selisih > 7) {
        $denda = ($selisih - 7) * 1000;
    }

    mysqli_query($conn, "UPDATE peminjaman SET
        tanggal_kembali='$tanggal_kembali',
        status='kembali',
        denda='$denda'
        WHERE id_pinjam='$id'
    ");

    mysqli_query($conn, "UPDATE buku SET stok=stok+1 WHERE id_buku='{$d['id_buku']}'");

    echo "<script>alert('Buku dikembalikan')</script>";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sistem Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">

    <h1>Sistem Perpustakaan</h1>

    <a href="index.php" class="btn btn-dark">Dashboard</a>
    <a href="index.php?page=buku" class="btn btn-primary">Data Buku</a>
    <a href="index.php?page=pinjam" class="btn btn-success">Peminjaman</a>
    <a href="index.php?page=data_pinjam" class="btn btn-warning">Data Peminjaman</a>

    <hr>

<?php

// DASHBOARD
if($page == 'dashboard') {
?>

<h3>Dashboard</h3>
<p>Selamat datang di Sistem Perpustakaan</p>

<?php
}

// DATA BUKU
if($page == 'buku') {

    $data = mysqli_query($conn, "SELECT * FROM buku");
?>

<h3>Data Buku</h3>

<button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalTambah">
Tambah Buku
</button>

<table class="table table-bordered">
    <tr>
        <th>No</th>
        <th>Judul</th>
        <th>Penulis</th>
        <th>Stok</th>
        <th>Aksi</th>
    </tr>

<?php
$no = 1;
while($d = mysqli_fetch_assoc($data)) {
?>

<tr>
    <td><?= $no++ ?></td>
    <td><?= $d['judul'] ?></td>
    <td><?= $d['penulis'] ?></td>
    <td><?= $d['stok'] ?></td>
    <td>

        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#edit<?= $d['id_buku'] ?>">
        Edit
        </button>

        <a href="index.php?page=buku&hapus=<?= $d['id_buku'] ?>" class="btn btn-danger btn-sm">
        Hapus
        </a>

    </td>
</tr>

<div class="modal fade" id="edit<?= $d['id_buku'] ?>">
<div class="modal-dialog">
<div class="modal-content">

<div class="modal-header">
<h5>Edit Buku</h5>
</div>

<form method="POST">
<div class="modal-body">

<input type="hidden" name="id" value="<?= $d['id_buku'] ?>">

<input type="text" name="judul" class="form-control mb-2" value="<?= $d['judul'] ?>">

<input type="text" name="penulis" class="form-control mb-2" value="<?= $d['penulis'] ?>">

<input type="number" name="stok" class="form-control mb-2" value="<?= $d['stok'] ?>">

</div>

<div class="modal-footer">
<button type="submit" name="update_buku" class="btn btn-primary">
Update
</button>
</div>

</form>

</div>
</div>
</div>

<?php } ?>

</table>

<div class="modal fade" id="modalTambah">
<div class="modal-dialog">
<div class="modal-content">

<div class="modal-header">
<h5>Tambah Buku</h5>
</div>

<form method="POST">
<div class="modal-body">

<input type="text" name="judul" class="form-control mb-2" placeholder="Judul Buku">

<input type="text" name="penulis" class="form-control mb-2" placeholder="Penulis">

<input type="text" name="penerbit" class="form-control mb-2" placeholder="Penerbit">

<input type="number" name="tahun" class="form-control mb-2" placeholder="Tahun">

<input type="number" name="stok" class="form-control mb-2" placeholder="Stok">

</div>

<div class="modal-footer">
<button type="submit" name="tambah_buku" class="btn btn-success">
Simpan
</button>
</div>

</form>

</div>
</div>
</div>

<?php }

// PINJAM
if($page == 'pinjam') {
?>

<h3>Peminjaman Buku</h3>

<form method="POST">

<label>Anggota</label>
<select name="anggota" class="form-control mb-3">

<?php
$a = mysqli_query($conn, "SELECT * FROM anggota");
while($anggota = mysqli_fetch_assoc($a)) {
?>

<option value="<?= $anggota['id_anggota'] ?>">
<?= $anggota['nama'] ?>
</option>

<?php } ?>

</select>

<label>Buku</label>
<select name="buku" class="form-control mb-3">

<?php
$b = mysqli_query($conn, "SELECT * FROM buku");
while($bk = mysqli_fetch_assoc($b)) {
?>

<option value="<?= $bk['id_buku'] ?>">
<?= $bk['judul'] ?>
</option>

<?php } ?>

</select>

<button type="submit" name="pinjam" class="btn btn-success">
Pinjam Buku
</button>

</form>

<?php }

// DATA PEMINJAMAN
if($page == 'data_pinjam') {

$data = mysqli_query($conn, "SELECT
    peminjaman.*,
    anggota.nama,
    buku.judul
    FROM peminjaman
    JOIN anggota ON peminjaman.id_anggota = anggota.id_anggota
    JOIN buku ON peminjaman.id_buku = buku.id_buku
");
?>

<h3>Data Peminjaman</h3>

<table class="table table-bordered">
<tr>
    <th>Nama</th>
    <th>Buku</th>
    <th>Tanggal</th>
    <th>Status</th>
    <th>Denda</th>
    <th>Aksi</th>
</tr>

<?php while($d = mysqli_fetch_assoc($data)) { ?>

<tr>
    <td><?= $d['nama'] ?></td>
    <td><?= $d['judul'] ?></td>
    <td><?= $d['tanggal_pinjam'] ?></td>
    <td><?= $d['status'] ?></td>
    <td>Rp.<?= $d['denda'] ?></td>
    <td>

    <?php if($d['status'] == 'dipinjam') { ?>

    <a href="index.php?page=data_pinjam&kembali=<?= $d['id_pinjam'] ?>"
    class="btn btn-primary btn-sm">
    Kembalikan
    </a>

    <?php } ?>

    </td>
</tr>

<?php } ?>

</table>

<?php } ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>