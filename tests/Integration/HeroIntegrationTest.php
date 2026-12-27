<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use App\Models\LandingSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class HeroIntegrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * IT-04 / ADM-HERO-007
     *
     * Skenario:
     * Admin mengubah judul Hero menjadi "Jelajah Kalisawah",
     * kemudian halaman utama dibuka.
     *
     * Hasil yang diharapkan:
     * Judul baru tersimpan di database dan tampil
     * pada halaman utama.
     */
    public function test_admin_mengubah_judul_hero_dan_tampil_di_halaman_utama(): void
    {
        Storage::fake('public');

        // Membuat akun Admin
        $admin = new User();

        $admin->forceFill([
            'name' => 'Admin Pengujian',
            'email' => 'adminhero@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ])->save();

        // Admin melakukan login
        $this->actingAs($admin);

        // Membuat data Hero awal
        $setting = LandingSetting::create([
            'hero_title' => 'Selamat Datang di Kalisawah',
            'hero_subtitle' => 'Wisata Alam Banyuwangi',
            'hero_image_path' => null,
            'hero_image_path_2' => null,
            'hero_image_path_3' => null,
        ]);

        // Admin mengubah judul Hero
        $response = $this->put(
            route('admin.landing-settings.update', $setting->id),
            [
                'hero_title' => 'Jelajah Kalisawah',
            ]
        );

        // Memastikan proses update berhasil
        $response->assertRedirect(
            route('admin.landing-settings.index')
        );

        // Memastikan judul baru tersimpan di database
        $this->assertDatabaseHas('landing_settings', [
            'id' => $setting->id,
            'hero_title' => 'Jelajah Kalisawah',
        ]);

        // Pengunjung membuka halaman utama
        $halamanUtama = $this->get(route('landing-page.home'));

        // Memastikan halaman utama berhasil dibuka
        $halamanUtama->assertStatus(200);

        // Memastikan judul Hero terbaru ditampilkan
        $halamanUtama->assertSee('Jelajah Kalisawah');
    }

    /**
     * IT-04 / ADM-HERO-010
     *
     * Skenario:
     * Admin mengunggah file PDF sebagai gambar slider.
     *
     * Hasil yang diharapkan:
     * File PDF ditolak dan data Hero lama tetap tersimpan.
     */
    public function test_admin_tidak_dapat_mengunggah_pdf_sebagai_gambar_slider(): void
    {
        Storage::fake('public');

        // Membuat akun Admin
        $admin = new User();

        $admin->forceFill([
            'name' => 'Admin Pengujian',
            'email' => 'adminhero2@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ])->save();

        // Admin melakukan login
        $this->actingAs($admin);

        // Menyiapkan gambar slider lama
        $gambarLama = 'landing/slider-lama.jpg';

        Storage::disk('public')->put(
            $gambarLama,
            'gambar slider lama'
        );

        // Membuat data Hero awal
        $setting = LandingSetting::create([
            'hero_title' => 'Jelajah Kalisawah',
            'hero_subtitle' => 'Wisata Alam Banyuwangi',
            'hero_image_path' => $gambarLama,
            'hero_image_path_2' => null,
            'hero_image_path_3' => null,
        ]);

        // Admin mengunggah file PDF sebagai gambar slider
        $response = $this->put(
            route('admin.landing-settings.update', $setting->id),
            [
                'hero_title' => 'Jelajah Kalisawah',
                'hero_image' => UploadedFile::fake()->create(
                    'slider.pdf',
                    100,
                    'application/pdf'
                ),
            ]
        );

        // Memastikan file PDF ditolak oleh validasi
        $response->assertSessionHasErrors('hero_image');

        // Memastikan judul lama tetap tersimpan
        $this->assertDatabaseHas('landing_settings', [
            'id' => $setting->id,
            'hero_title' => 'Jelajah Kalisawah',
            'hero_image_path' => $gambarLama,
        ]);

        // Memastikan file gambar lama tidak terhapus
        Storage::disk('public')->assertExists($gambarLama);

        // Memastikan data Hero tidak berubah
        $setting->refresh();

        $this->assertEquals(
            'Jelajah Kalisawah',
            $setting->hero_title
        );

        $this->assertEquals(
            $gambarLama,
            $setting->hero_image_path
        );
    }
}
