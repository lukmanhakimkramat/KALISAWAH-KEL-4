<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use App\Models\Fasilitas;
use App\Models\KategoriFasilitas;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FasilitasIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Membuat admin tanpa menggunakan User Factory
        $admin = new User();

        $admin->forceFill([
            'name' => 'Admin Testing',
            'email' => 'admin_testing@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ])->save();

        $this->actingAs($admin);
    }

    /**
     * IT-07
     * ADM-KATFAS-018 / ADM-FAS-006
     *
     * Admin menambahkan fasilitas pada kategori Perlengkapan,
     * kemudian mencoba menghapus kategori yang masih digunakan.
     */
    public function test_kategori_fasilitas_yang_masih_digunakan_tidak_dapat_dihapus(): void
    {
        // 1. Membuat kategori Perlengkapan
        $kategori = KategoriFasilitas::create([
            'nama_kategori' => 'Perlengkapan',
        ]);

        // 2. Admin menambahkan fasilitas pada kategori tersebut
        $responseTambah = $this->post(
            route('admin.fasilitas.store'),
            [
                'kategori_fasilitas_id' => $kategori->id,
                'nama_fasilitas' => 'Pelampung',
                'tipe_fasilitas' => 'sewa',
                'harga' => 25000,
                'stok' => 10,
                'deskripsi' => 'Pelampung untuk kegiatan wisata',
                'status' => 'aktif',
            ]
        );

        // 3. Memastikan fasilitas berhasil ditambahkan
        $responseTambah->assertRedirect();

        $this->assertDatabaseHas('fasilitas', [
            'kategori_fasilitas_id' => $kategori->id,
            'nama_fasilitas' => 'Pelampung',
            'tipe_fasilitas' => 'sewa',
        ]);

        // 4. Memastikan relasi fasilitas dengan kategori benar
        $fasilitas = Fasilitas::where(
            'nama_fasilitas',
            'Pelampung'
        )->firstOrFail();

        $this->assertEquals(
            $kategori->id,
            $fasilitas->kategori_fasilitas_id
        );

        $this->assertEquals(
            'Perlengkapan',
            $fasilitas->kategori->nama_kategori
        );

        // 5. Admin mencoba menghapus kategori yang masih digunakan
        $responseHapus = $this
            ->from(route('admin.kategori-fasilitas.index'))
            ->delete(
                route('admin.kategori-fasilitas.destroy', $kategori->id)
            );

        // 6. Sistem menolak penghapusan kategori
        $responseHapus->assertRedirect(
            route('admin.kategori-fasilitas.index')
        );

        $responseHapus->assertSessionHas(
            'error',
            'Kategori tidak dapat dihapus karena masih digunakan oleh fasilitas'
        );

        // 7. Memastikan kategori tetap tersimpan
        $this->assertDatabaseHas('kategori_fasilitas', [
            'id' => $kategori->id,
            'nama_kategori' => 'Perlengkapan',
        ]);

        // 8. Memastikan relasi fasilitas tetap tersimpan
        $this->assertDatabaseHas('fasilitas', [
            'id' => $fasilitas->id,
            'kategori_fasilitas_id' => $kategori->id,
        ]);
    }
}
