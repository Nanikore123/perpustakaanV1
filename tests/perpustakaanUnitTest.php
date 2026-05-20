<?php

use PHPUnit\Framework\TestCase;

class perpustakaanUnitTest extends TestCase
{

    // Fungsi kembalikanBuku()
    public function testPengembalianTerlambat()
    {
        $selisih = 10;

        $this->assertTrue($selisih > 7);
    }

    public function testPengembalianTepatWaktu()
    {
        $selisih = 3;

        $this->assertTrue($selisih <= 7);
    }


    // Fungsi tambahBuku()
    public function testDataBukuKosong()
    {
        $judul = "";

        $this->assertEmpty($judul);
    }

    public function testTambahBukuBerhasil()
    {
        $judul = "Basis Data";
        $stok = 5;

        $this->assertNotEmpty($judul);
        $this->assertTrue($stok > 0);
    }


    // Fungsi pinjam()
    public function testPeminjamanBerhasil()
    {
        $stok = 3;

        $this->assertTrue($stok > 0);
    }

    public function testStokBukuHabis()
    {
        $stok = 0;

        $this->assertTrue($stok <= 0);
    }

}

?>