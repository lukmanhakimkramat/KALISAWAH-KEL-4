<?php

namespace Tests\Integration;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Membuat akun admin untuk pengujian
        $admin = new User();

        $admin->forceFill([
            'name' => 'Admin Testing',
            'email' => 'admin_testing@gmail.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ])->save();
    }

    /**
     * IT-11
     * TC-ADM-AUTH-001, 006
     *
     * 1. Admin login menggunakan akun valid dan membuka dashboard.
     * 2. Admin logout kemudian mencoba membuka dashboard kembali.
     */
    public function test_admin_login_dashboard_logout_dan_akses_dashboard_setelah_logout(): void
    {
        // 1. Admin melakukan login dengan akun valid
        $responseLogin = $this->post('/admin/login', [
            'email' => 'admin_testing@gmail.com',
            'password' => 'password123',
        ]);

        // 2. Memastikan login berhasil dan diarahkan ke dashboard
        $responseLogin->assertRedirect('/admin/dashboard');

        $this->assertAuthenticated();

        // 3. Admin membuka dashboard
        $responseDashboard = $this->get('/admin/dashboard');

        $responseDashboard->assertOk();

        // 4. Admin melakukan logout
        $responseLogout = $this->post('/admin/logout');

        $responseLogout->assertRedirect('/admin/login');

        $this->assertGuest();

        // 5. Admin mencoba membuka dashboard setelah logout
        $responseDashboardSetelahLogout = $this->get('/admin/dashboard');

        // 6. Sistem mengarahkan admin kembali ke halaman login
        $responseDashboardSetelahLogout->assertRedirect('/admin/login');

        $this->assertGuest();
    }
}
