<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('Masuk ke Nadi Klinik');
    }

    public function test_user_can_login_and_access_berobat_dashboard(): void
    {
        $this->seed();

        $response = $this->post('/login', [
            'email' => 'resepsionis@nadiklinik.id',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('berobat.index'));
        $this->actingAs(User::where('email', 'resepsionis@nadiklinik.id')->first())
            ->get(route('berobat.index'))
            ->assertStatus(200)
            ->assertSee('Dashboard berobat');
    }

    public function test_dokter_cannot_access_finance_route(): void
    {
        $this->seed();

        $dokter = User::where('email', 'dokter@nadiklinik.id')->first();

        $this->actingAs($dokter)
            ->get(route('finance.index'))
            ->assertStatus(403);
    }
}
