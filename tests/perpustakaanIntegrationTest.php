<?php

use PHPUnit\Framework\TestCase;

class SimulasiDatabase
{
    // Data anggota simulasi
    public static function getAnggota(): array
    {
        return [
            ['id_anggota' => 1, 'nama' => 'Budi Santoso', 'status' => 'aktif'],
            ['id_anggota' => 2, 'nama' => 'Siti Rahayu',  'status' => 'aktif'],
            ['id_anggota' => 3, 'nama' => 'Ahmad Fauzi',  'status' => 'nonaktif'],
        ];
    }

    // Data buku simulasi
    public static function getBuku(): array
    {
        return [
            ['id_buku' => 1, 'judul' => 'Basis Data',            'stok' => 5],
            ['id_buku' => 2, 'judul' => 'Pemrograman PHP',        'stok' => 0],
            ['id_buku' => 3, 'judul' => 'Algoritma dan Struktur', 'stok' => 3],
        ];
    }

    // Data peminjaman simulasi
    public static function getPeminjaman(): array
    {
        return [
            [
                'id_peminjaman'   => 1,
                'id_anggota'      => 1,
                'id_buku'         => 1,
                'tanggal_pinjam'  => '2025-05-01',
                'tanggal_kembali' => null,
                'status'          => 'dipinjam',
                'denda'           => 0,
            ],
            [
                'id_peminjaman'   => 2,
                'id_anggota'      => 2,
                'id_buku'         => 3,
                'tanggal_pinjam'  => '2025-04-20',
                'tanggal_kembali' => null,
                'status'          => 'dipinjam',
                'denda'           => 0,
            ],
        ];
    }
}

class IntegrasiBusiness
{

    // Cari anggota berdasarkan ID (modul Anggota)
    public static function cariAnggota(int $idAnggota): ?array
    {
        foreach (SimulasiDatabase::getAnggota() as $anggota) {
            if ($anggota['id_anggota'] === $idAnggota) {
                return $anggota;
            }
        }
        return null;
    }

    // Cari buku berdasarkan ID (modul Buku)
    public static function cariBuku(int $idBuku): ?array
    {
        foreach (SimulasiDatabase::getBuku() as $buku) {
            if ($buku['id_buku'] === $idBuku) {
                return $buku;
            }
        }
        return null;
    }

    // Proses peminjaman (modul Peminjaman Bottom-Up)
    // Integrasi: Anggota + Buku → Peminjaman

    public static function prosesPeminjaman(int $idAnggota, int $idBuku): array
    {
        // Cek Modul Anggota
        $anggota = self::cariAnggota($idAnggota);
        if ($anggota === null) {
            return ['sukses' => false, 'pesan' => 'Anggota tidak ditemukan'];
        }
        if ($anggota['status'] !== 'aktif') {
            return ['sukses' => false, 'pesan' => 'Anggota tidak aktif'];
        }

        // Cek Modul Buku
        $buku = self::cariBuku($idBuku);
        if ($buku === null) {
            return ['sukses' => false, 'pesan' => 'Buku tidak ditemukan'];
        }
        if ($buku['stok'] <= 0) {
            return ['sukses' => false, 'pesan' => 'Stok buku habis'];
        }

        // Simpan peminjaman (simulasi DB) & kurangi stok
        $stokSetelah = $buku['stok'] - 1;
        return [
            'sukses'       => true,
            'pesan'        => 'Peminjaman berhasil',
            'stok_setelah' => $stokSetelah,
        ];
    }

    // Pengembalian dengan hitung denda (modul Pengembalian Bottom-Up)
    // Integrasi: Peminjaman → Pengembalian + Denda
    public static function prosesKembali(int $idPeminjaman, string $tanggalKembali): array
    {
        // Cari data peminjaman
        $pinjam = null;
        foreach (SimulasiDatabase::getPeminjaman() as $p) {
            if ($p['id_peminjaman'] === $idPeminjaman) {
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

        // Hitung denda: Rp 1.000 per hari jika terlambat (> 7 hari)
        $denda = 0;
        if ($selisih > 7) {
            $denda = ($selisih - 7) * 1000;
        }

        return [
            'sukses'       => true,
            'pesan'        => 'Pengembalian berhasil',
            'selisih_hari' => $selisih,
            'denda'        => $denda,
            'status_baru'  => 'kembali',
            'stok_tambah'  => 1,
        ];
    }
}

class perpustakaanIntegrationTest extends TestCase
{
    // TC-INT-01
    public function testAnggotaTidakTerdaftar(): void
    {
        // ID anggota yang tidak ada di database (ID = 99)
        $hasil = IntegrasiBusiness::prosesPeminjaman(99, 1);

        $this->assertFalse(
            $hasil['sukses'],
            'Sistem seharusnya menolak anggota yang tidak terdaftar'
        );
        $this->assertEquals(
            'Anggota tidak ditemukan',
            $hasil['pesan']
        );
    }

    // TC-INT-01b
    public function testAnggotaStatusNonaktif(): void
    {
        // ID anggota = 3 (status nonaktif di simulasi)
        $hasil = IntegrasiBusiness::prosesPeminjaman(3, 1);

        $this->assertFalse(
            $hasil['sukses'],
            'Anggota nonaktif seharusnya tidak bisa meminjam buku'
        );
        $this->assertEquals(
            'Anggota tidak aktif',
            $hasil['pesan']
        );
    }

    // TC-INT-02
    public function testPeminjamanBerhasilStokBerkurang(): void
    {
        // ID anggota = 1 (aktif), ID buku = 1 (stok = 5)
        $bukuSebelum = IntegrasiBusiness::cariBuku(1);
        $hasil       = IntegrasiBusiness::prosesPeminjaman(1, 1);

        $this->assertTrue(
            $hasil['sukses'],
            'Peminjaman dengan anggota aktif dan stok tersedia harus berhasil'
        );
        $this->assertEquals('Peminjaman berhasil', $hasil['pesan']);

        // Verifikasi stok berkurang tepat 1
        $this->assertEquals(
            $bukuSebelum['stok'] - 1,
            $hasil['stok_setelah'],
            'Stok buku harus berkurang 1 setelah peminjaman berhasil'
        );
    }

    // TC-INT-03
    public function testPeminjamanGagalKarenaStokHabis(): void
    {
         // ID anggota = 1 (aktif), ID buku = 2 (stok = 0)
        $hasil = IntegrasiBusiness::prosesPeminjaman(1, 2);

        $this->assertFalse(
            $hasil['sukses'],
            'Peminjaman harus ditolak ketika stok buku = 0'
        );
        $this->assertEquals(
            'Stok buku habis',
            $hasil['pesan']
        );
    }

    // TC-INT-04a
    public function testPengembalianTerlambatDendaDihitung(): void
    {
        $hasil = IntegrasiBusiness::prosesKembali(1, '2025-05-12');

        $this->assertTrue($hasil['sukses']);
        $this->assertEquals('kembali', $hasil['status_baru']);

        // Denda harus terhitung karena terlambat
        $this->assertGreaterThan(
            0,
            $hasil['denda'],
            'Denda harus lebih dari 0 untuk pengembalian terlambat'
        );

        // Selisih hari: 2025-05-01 → 2025-05-12 = 11 hari
        $this->assertEquals(11, $hasil['selisih_hari']);

        // Denda = (11 - 7) * 1000 = 4000
        $this->assertEquals(4000, $hasil['denda']);

        // Stok buku harus kembali bertambah 1
        $this->assertEquals(1, $hasil['stok_tambah']);
    }

    // TC-INT-04b 
    public function testPengembalianTepatBatasDendaNol(): void
    {
        // ID peminjaman = 1, tanggal pinjam = 2025-05-01
        // Tanggal kembali = 2025-05-08 → selisih = 7 hari (tidak kena denda)
        $hasil = IntegrasiBusiness::prosesKembali(1, '2025-05-08');

        $this->assertTrue($hasil['sukses']);
        $this->assertEquals('kembali', $hasil['status_baru']);
        $this->assertEquals(0, $hasil['denda'], 'Pengembalian tepat 7 hari tidak boleh kena denda');
        $this->assertEquals(7, $hasil['selisih_hari']);
        $this->assertEquals(1, $hasil['stok_tambah']);
    }
}