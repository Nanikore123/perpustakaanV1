<?php

use PHPUnit\Framework\TestCase;

class SimulasiSistem
{
    // Data Users
    public static function getUsers(): array
    {
        return [
            [
                'id'       => 1,
                'nama'     => 'Budi Santoso',
                'username' => 'petugas01',
                'password' => 'petugas123', 
                'role'     => 'user',
            ],
            [
                'id'       => 2,
                'nama'     => 'Admin Utama',
                'username' => 'admin01',
                'password' => 'admin123',
                'role'     => 'admin',
            ],
        ];
    }

    // Data Buku
    public static function getBuku(): array
    {
        return [
            ['id' => 1, 'judul' => 'Basis Data',            'penulis' => 'Raghu Ramakrishnan', 'penerbit' => 'McGraw-Hill', 'tahun' => 2003, 'stok' => 5],
            ['id' => 2, 'judul' => 'Pemrograman PHP',        'penulis' => 'Kevin Tatroe',        'penerbit' => "O'Reilly",   'tahun' => 2020, 'stok' => 0],
            ['id' => 3, 'judul' => 'Algoritma dan Struktur', 'penulis' => 'Thomas H. Cormen',    'penerbit' => 'MIT Press',  'tahun' => 2009, 'stok' => 3],
        ];
    }

    // Data Anggota 
    public static function getAnggota(): array
    {
        return [
            ['id_anggota' => 1, 'nama' => 'Budi Santoso', 'status' => 'aktif'],
            ['id_anggota' => 3, 'nama' => 'Ahmad Fauzi',  'status' => 'nonaktif'],
        ];
    }

    // Data Peminjaman Aktif
    public static function getPeminjaman(): array
    {
        return [
            [
                'id'             => 1,
                'user_id'        => 1,
                'buku_id'        => 1,
                'tanggal_pinjam' => '2025-05-01',
                'status'         => 'dipinjam',
            ],
        ];
    }
}

class SistemPerpustakaan
{
    // Proses Login
    public static function login(string $username, string $password): array
    {
        foreach (SimulasiSistem::getUsers() as $user) {
            if ($user['username'] === $username && $user['password'] === $password) {
                return [
                    'sukses'   => true,
                    'pesan'    => 'Login berhasil',
                    'role'     => $user['role'],
                    'dashboard'=> $user['role'] === 'admin' ? 'dashboard_admin' : 'dashboard_petugas',
                ];
            }
        }
        return ['sukses' => false, 'pesan' => 'Username atau password salah'];
    }

    // Proses Penambahan buku oleh admin
    public static function tambahBuku(array $data): array
    {
        $required = ['judul', 'penulis', 'penerbit', 'tahun', 'stok'];
        foreach ($required as $field) {
            if (empty($data[$field]) && $data[$field] !== 0) {
                return ['sukses' => false, 'pesan' => "Field '$field' tidak boleh kosong"];
            }
        }
        if (!is_int($data['stok']) || $data['stok'] < 0) {
            return ['sukses' => false, 'pesan' => 'Stok harus berupa angka positif'];
        }
        // Simulasi penyimpanan ke database
        return ['sukses' => true, 'pesan' => 'Buku berhasil ditambahkan', 'id_buku_baru' => 99];
    }

    // Proses Peminjaman buku
    public static function pinjamBuku(int $idAnggota, int $idBuku): array
    {
        // Cek anggota
        $anggota = null;
        foreach (SimulasiSistem::getAnggota() as $a) {
            if ($a['id_anggota'] === $idAnggota) {
                $anggota = $a;
                break;
            }
        }
        if ($anggota === null) {
            return ['sukses' => false, 'pesan' => 'Anggota tidak ditemukan'];
        }
        if ($anggota['status'] !== 'aktif') {
            return ['sukses' => false, 'pesan' => 'Anggota tidak aktif'];
        }

        // Cek buku & stok
        $buku = null;
        foreach (SimulasiSistem::getBuku() as $b) {
            if ($b['id'] === $idBuku) {
                $buku = $b;
                break;
            }
        }
        if ($buku === null) {
            return ['sukses' => false, 'pesan' => 'Buku tidak ditemukan'];
        }
        if ($buku['stok'] <= 0) {
            return ['sukses' => false, 'pesan' => 'Stok habis'];
        }

        $stokSetelah = $buku['stok'] - 1;
        return [
            'sukses'       => true,
            'pesan'        => 'Peminjaman berhasil',
            'stok_setelah' => $stokSetelah,
        ];
    }

    // Proses Pengembalian buku.
    public static function kembalikanBuku(int $idPeminjaman, string $tanggalKembali): array
    {
        // Cari data peminjaman
        $pinjam = null;
        foreach (SimulasiSistem::getPeminjaman() as $p) {
            if ($p['id'] === $idPeminjaman) {
                $pinjam = $p;
                break;
            }
        }
        if ($pinjam === null) {
            return ['sukses' => false, 'pesan' => 'Data peminjaman tidak ditemukan'];
        }

        // Hitung selisih hari
        $tglPinjam  = new DateTime($pinjam['tanggal_pinjam']);
        $tglKembali = new DateTime($tanggalKembali);
        $selisih    = (int) $tglPinjam->diff($tglKembali)->days;

        $denda = ($selisih > 7) ? ($selisih - 7) * 1000 : 0;

        return [
            'sukses'       => true,
            'pesan'        => 'Pengembalian berhasil',
            'selisih_hari' => $selisih,
            'denda'        => $denda,
            'status_baru'  => 'kembali',
        ];
    }
}

class perpustakaanSystemTest extends TestCase
{

    // TC-SYS-01
    public function testTC_SYS_01_LoginPetugasValid(): void
    {
        // Input : username = petugas01 (valid), password = petugas123 (valid)
        $hasil = SistemPerpustakaan::login('petugas01', 'petugas123');

        $this->assertTrue($hasil['sukses'], 'Login dengan kredensial valid harus berhasil');
        $this->assertEquals('Login berhasil', $hasil['pesan']);
        $this->assertEquals('dashboard_petugas', $hasil['dashboard']);
    }

    // TC-SYS-02
    public function testTC_SYS_02_AdminTambahBukuBaru(): void
    {
        // Data buku lengkap dan valid
        $dataBuku = [
            'judul'    => 'Clean Code',
            'penulis'  => 'Robert C. Martin',
            'penerbit' => 'Prentice Hall',
            'tahun'    => 2008,
            'stok'     => 4,
        ];

        // Proses tambah buku
        $hasil = SistemPerpustakaan::tambahBuku($dataBuku);

        $this->assertTrue($hasil['sukses'], 'Penambahan buku dengan data lengkap harus berhasil');
        $this->assertEquals('Buku berhasil ditambahkan', $hasil['pesan']);
        $this->assertNotEmpty($hasil['id_buku_baru']);
    }

    // TC-SYS-03
    public function testPetugasProsesKetersediaanBuku(): void
    {
        // ID anggota = 1 (aktif), ID buku = 1 (stok = 5)
        $hasil = SistemPerpustakaan::pinjamBuku(1, 1);

        $this->assertTrue($hasil['sukses'], 'Peminjaman buku tersedia oleh anggota aktif harus berhasil');
        $this->assertEquals('Peminjaman berhasil', $hasil['pesan']);
        $this->assertEquals(4, $hasil['stok_setelah'], 'Stok harus berkurang dari 5 menjadi 4');
    }

    // TC-SYS-04
    public function testLoginPasswordSalah(): void
    {
        // Input : username = petugas01 (valid), password = salahpass (tidak valid)
        $hasil = SistemPerpustakaan::login('petugas01', 'salahpass');

        $this->assertFalse($hasil['sukses'], 'Login dengan password salah harus ditolak');
        $this->assertEquals('Username atau password salah', $hasil['pesan']);
    }

    // TC-SYS-05
    public function testPeminjamanAnggotaTidakTerdaftar(): void
    {
        // Input : id_anggota = 999 (tidak ada di database)
        $hasil = SistemPerpustakaan::pinjamBuku(999, 1);

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals('Anggota tidak ditemukan', $hasil['pesan']);
    }

    // TC-SYS-06 
    public function testPeminjamanAnggotaTidakAktif(): void
    {
        // Input : id_anggota = 3 (nonaktif), id_buku = 1 (stok = 5 / tersedia)
        $hasil = SistemPerpustakaan::pinjamBuku(3, 1);

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals('Anggota tidak aktif', $hasil['pesan']);
    }

    // TC-SYS-07 
    public function testPengembalianTepatBatas7Hari(): void
    {
        // Input : id_peminjaman = 1, pinjam 2025-05-01, kembali 2025-05-08
        $hasil = SistemPerpustakaan::kembalikanBuku(1, '2025-05-08');

        $this->assertTrue($hasil['sukses']);
        $this->assertEquals(7, $hasil['selisih_hari'], 'Selisih harus tepat 7 hari');
        $this->assertEquals(0, $hasil['denda'], 'Pengembalian tepat 7 hari tidak boleh dikenai denda');
        $this->assertEquals('kembali', $hasil['status_baru']);
    }

    // TC-SYS-08
    public function testPengembalianMelewatiBatas8Hari(): void
    {
        // Input : id_peminjaman = 1, pinjam 2025-05-01, kembali 2025-05-09
        $hasil = SistemPerpustakaan::kembalikanBuku(1, '2025-05-09');

        $this->assertTrue($hasil['sukses']);
        $this->assertEquals(8, $hasil['selisih_hari'], 'Selisih harus 8 hari');
        $this->assertGreaterThan(0, $hasil['denda'], 'Keterlambatan 8 hari harus menghasilkan denda');
        $this->assertEquals(1000, $hasil['denda'], 'Denda untuk 1 hari terlambat = Rp 1.000');
    }

    // TC-SYS-09
    public function testAnggotaAktifStokTersedia(): void
    {
        // Input : id_anggota = 1 (aktif), id_buku = 1 (stok = 5)
        $hasil = SistemPerpustakaan::pinjamBuku(1, 1);

        $this->assertTrue($hasil['sukses']);
        $this->assertEquals('Peminjaman berhasil', $hasil['pesan']);
        $this->assertGreaterThanOrEqual(0, $hasil['stok_setelah'], 'Stok setelah peminjaman harus >= 0');
    }

    // TC-SYS-10
    public function testAnggotaAktifStokHabis(): void
    {
        // Input : id_anggota = 1 (aktif), id_buku = 2 (stok = 0)
        $hasil = SistemPerpustakaan::pinjamBuku(1, 2);

        $this->assertFalse($hasil['sukses']);
        $this->assertEquals('Stok habis', $hasil['pesan']);
    }
}