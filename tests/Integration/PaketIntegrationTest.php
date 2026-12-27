<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\KategoriPaket;
use App\Models\PaketWisata;
use App\Models\Fasilitas;
use Illuminate\Foundation\Testing\RefreshDatabase;

class PaketIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * IT-03 / WEB-PAKET-004
     *
     * Pengunjung membuka kategori Rafting
     * yang memiliki 1 paket Aktif dan 1 paket Nonaktif.
     *
     * Hasil:
     * Hanya paket Aktif yang tampil beserta fasilitasnya.
     */
    public function test_pengunjung_melihat_paket_aktif_beserta_fasilitasnya(): void
    {
        $kategori = KategoriPaket::create([
            'nama_kategori' => 'Rafting',
            'slug' => 'rafting',
            'deskripsi' => 'Kategori wisata rafting',
        ]);

        $paketAktif = PaketWisata::create([
            'kategori_paket_id' => $kategori->id,
            'nama_paket' => 'Paket Rafting Aktif',
            'deskripsi' => 'Paket rafting untuk pengunjung',
            'harga' => 150000,
            'kapasitas' => 10,
            'durasi' => '2 Jam',
            'status' => 'Aktif',
            'gambar' => null,
        ]);

        $paketNonaktif = PaketWisata::create([
            'kategori_paket_id' => $kategori->id,
            'nama_paket' => 'Paket Rafting Nonaktif',
            'deskripsi' => 'Paket rafting tidak tersedia',
            'harga' => 200000,
            'kapasitas' => 5,
            'durasi' => '3 Jam',
            'status' => 'Nonaktif',
            'gambar' => null,
        ]);

        $fasilitas = Fasilitas::create([
            'kategori_fasilitas_id' => null,
            'nama_fasilitas' => 'Peralatan Rafting',
            'tipe_fasilitas' => 'paket',
            'harga' => 0,
            'stok' => 10,
            'deskripsi' => 'Peralatan untuk kegiatan rafting',
            'gambar' => null,
            'status' => 'aktif',
        ]);

        // Menghubungkan fasilitas dengan paket Aktif
        $paketAktif->fasilitas()->attach($fasilitas->id, [
            'jumlah' => 1,
            'keterangan' => 'Termasuk dalam paket',
        ]);

        // Memastikan relasi tersimpan di database
        $this->assertDatabaseHas('paket_fasilitas', [
            'paket_wisata_id' => $paketAktif->id,
            'fasilitas_id' => $fasilitas->id,
            'jumlah' => 1,
        ]);

        // Pengunjung membuka kategori Rafting
        $response = $this->get(
            route('kategori.detail', $kategori->slug)
        );

        $response->assertStatus(200);
        $response->assertSee('Paket Rafting Aktif');
        $response->assertDontSee('Paket Rafting Nonaktif');
        $response->assertSee('Peralatan Rafting');

        // Memastikan paket Nonaktif memang tersimpan
        $this->assertDatabaseHas('paket_wisata', [
            'id' => $paketNonaktif->id,
            'status' => 'Nonaktif',
        ]);
    }

    /**
     * IT-03 / WEB-PAKET-005
     *
     * Pengunjung membuka kategori tanpa paket.
     *
     * Hasil:
     * Sistem menampilkan pesan paket tidak tersedia.
     */
    public function test_pengunjung_melihat_pesan_jika_kategori_tidak_memiliki_paket(): void
    {
        $kategori = KategoriPaket::create([
            'nama_kategori' => 'Camping',
            'slug' => 'camping',
            'deskripsi' => 'Kategori wisata camping',
        ]);

        // Memastikan kategori tidak memiliki paket
        $this->assertDatabaseMissing('paket_wisata', [
            'kategori_paket_id' => $kategori->id,
        ]);

        // Pengunjung membuka kategori Camping
        $response = $this->get(
            route('kategori.detail', $kategori->slug)
        );

        $response->assertStatus(200);

        $response->assertSee(
            'Belum ada paket tersedia untuk kategori ini.'
        );
    }
}
