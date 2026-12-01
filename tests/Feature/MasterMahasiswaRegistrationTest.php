<?php

namespace Tests\Feature;

use App\Models\MasterMahasiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterMahasiswaRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /** @return array<string, string> */
    private function payload(string $nim): array
    {
        return [
            'nama' => 'Calon Mahasiswa',
            'nim' => $nim,
            'fakultas' => 'Matematika',
            'password' => 'secretsecret',
            'password_confirmation' => 'secretsecret',
        ];
    }

    public function test_registration_rejected_when_nim_not_in_master(): void
    {
        $response = $this->post(route('auth.register.store'), $this->payload('2404411999'));

        $response->assertSessionHasErrors('nim');
        $this->assertNull(User::where('nim', '2404411999')->first());
    }

    public function test_registration_rejected_when_nim_not_yet_verified(): void
    {
        MasterMahasiswa::factory()->create(['nim' => '2404411001']);

        $response = $this->post(route('auth.register.store'), $this->payload('2404411001'));

        $response->assertSessionHasErrors('nim');
        $this->assertNull(User::where('nim', '2404411001')->first());
    }

    public function test_registration_rejected_when_nim_inactive(): void
    {
        MasterMahasiswa::factory()->tidakAktif()->create(['nim' => '2404411002']);

        $response = $this->post(route('auth.register.store'), $this->payload('2404411002'));

        $response->assertSessionHasErrors('nim');
        $this->assertNull(User::where('nim', '2404411002')->first());
    }

    public function test_registration_succeeds_when_nim_active(): void
    {
        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411003']);

        $response = $this->post(route('auth.register.store'), $this->payload('2404411003'));

        $response->assertRedirect(route('login'));

        $user = User::where('nim', '2404411003')->first();
        $this->assertNotNull($user);
        $this->assertSame(3, $user->role_id);
        $this->assertTrue($user->is_verified === true);
    }

    public function test_registration_rejected_when_nim_already_used_by_another_account(): void
    {
        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411004']);
        $existing = $this->createApprovedStudent(['nim' => '2404411004']);
        $countBefore = User::where('nim', '2404411004')->count();

        $response = $this->post(route('auth.register.store'), $this->payload('2404411004'));

        $response->assertSessionHasErrors('nim');
        $this->assertSame($countBefore, User::where('nim', '2404411004')->count());
        $this->assertSame($existing->name, User::where('nim', '2404411004')->value('name'));
    }

    public function test_master_status_is_not_changed_by_registration(): void
    {
        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411005']);

        $this->post(route('auth.register.store'), $this->payload('2404411005'));

        $this->assertSame(
            MasterMahasiswa::STATUS_AKTIF,
            MasterMahasiswa::where('nim', '2404411005')->value('status_mahasiswa')
        );
    }

    public function test_registration_does_not_create_or_modify_staff_accounts(): void
    {
        $adminBefore = User::where('email', 'adminuncp@gmail.com')->firstOrFail();
        $dosenBefore = User::where('email', 'dosenuncp@gmail.com')->firstOrFail();
        $adminPassword = $adminBefore->password;
        $dosenPassword = $dosenBefore->password;

        MasterMahasiswa::factory()->aktif()->create(['nim' => '2404411006']);
        $this->post(route('auth.register.store'), $this->payload('2404411006'));

        $this->assertSame($adminPassword, $adminBefore->fresh()->password);
        $this->assertSame($dosenPassword, $dosenBefore->fresh()->password);
        $this->assertSame('admin', $adminBefore->fresh()->role->slug);
        $this->assertSame('dosen', $dosenBefore->fresh()->role->slug);
    }
}
