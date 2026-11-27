<?php

namespace Tests\Feature;

use App\Models\MaintenanceCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaintenanceCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function makeUser(string $roleSlug): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    // ── Authorization: guest ────────────────────────────────────────────

    public function test_guest_is_redirected_to_login_on_all_category_endpoints(): void
    {
        $category = MaintenanceCategory::factory()->create();

        $this->get(route('maintenance-categories.index'))->assertRedirect(route('login'));
        $this->get(route('maintenance-categories.create'))->assertRedirect(route('login'));
        $this->post(route('maintenance-categories.store'), ['name' => 'AC'])->assertRedirect(route('login'));
        $this->get(route('maintenance-categories.edit', $category))->assertRedirect(route('login'));
        $this->put(route('maintenance-categories.update', $category), ['name' => 'AC Baru'])->assertRedirect(route('login'));
        $this->delete(route('maintenance-categories.destroy', $category))->assertRedirect(route('login'));

        $this->assertDatabaseHas('maintenance_categories', ['id' => $category->id]);
    }

    // ── Authorization: dosen ────────────────────────────────────────────

    public function test_dosen_cannot_access_category_endpoints(): void
    {
        $dosen = $this->makeUser('dosen');
        $category = MaintenanceCategory::factory()->create();

        $this->actingAs($dosen)->get(route('maintenance-categories.index'))->assertForbidden();
        $this->actingAs($dosen)->get(route('maintenance-categories.create'))->assertForbidden();
        $this->actingAs($dosen)->post(route('maintenance-categories.store'), ['name' => 'TV Dosen'])->assertForbidden();
        $this->actingAs($dosen)->get(route('maintenance-categories.edit', $category))->assertForbidden();
        $this->actingAs($dosen)->put(route('maintenance-categories.update', $category), ['name' => 'TV U'])->assertForbidden();
        $this->actingAs($dosen)->delete(route('maintenance-categories.destroy', $category))->assertForbidden();

        // Data integrity: tidak ada baris baru, tidak ada penghapusan
        $this->assertDatabaseMissing('maintenance_categories', ['name' => 'TV Dosen']);
        $this->assertDatabaseHas('maintenance_categories', ['id' => $category->id]);
    }

    // ── Authorization: mahasiswa ───────────────────────────────────────

    public function test_mahasiswa_cannot_access_category_endpoints(): void
    {
        $student = $this->makeUser('mahasiswa');
        $category = MaintenanceCategory::factory()->create();

        $this->actingAs($student)->get(route('maintenance-categories.index'))->assertForbidden();
        $this->actingAs($student)->get(route('maintenance-categories.create'))->assertForbidden();
        $this->actingAs($student)->post(route('maintenance-categories.store'), ['name' => 'TV Siswa'])->assertForbidden();
        $this->actingAs($student)->get(route('maintenance-categories.edit', $category))->assertForbidden();
        $this->actingAs($student)->put(route('maintenance-categories.update', $category), ['name' => 'TV U'])->assertForbidden();
        $this->actingAs($student)->delete(route('maintenance-categories.destroy', $category))->assertForbidden();

        $this->assertDatabaseMissing('maintenance_categories', ['name' => 'TV Siswa']);
        $this->assertDatabaseHas('maintenance_categories', ['id' => $category->id]);
    }

    // ── Authorization: admin ───────────────────────────────────────────

    public function test_admin_can_access_index_and_create(): void
    {
        $admin = $this->makeUser('admin');
        $category = MaintenanceCategory::factory()->create(['name' => 'Papan Tulis']);

        $this->actingAs($admin)
            ->get(route('maintenance-categories.index'))
            ->assertOk()
            ->assertSee('Papan Tulis');

        $this->actingAs($admin)
            ->get(route('maintenance-categories.create'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('maintenance-categories.edit', $category))
            ->assertOk();
    }

    // ── CRUD ────────────────────────────────────────────────────────────

    public function test_admin_can_store_category(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post(route('maintenance-categories.store'), [
            'name' => 'Proyektor',
            'description' => 'Kerusakan proyektor ruangan',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('maintenance-categories.index'));
        $this->assertDatabaseHas('maintenance_categories', [
            'name' => 'Proyektor',
            'slug' => 'proyektor',
            'is_active' => true,
        ]);
    }

    public function test_admin_store_defaults_is_active_true(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('maintenance-categories.store'), [
            'name' => 'Lemari',
        ]);

        $this->assertDatabaseHas('maintenance_categories', [
            'name' => 'Lemari',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_update_category(): void
    {
        $admin = $this->makeUser('admin');
        $category = MaintenanceCategory::factory()->create([
            'name' => 'Laptop Lama',
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->put(route('maintenance-categories.update', $category), [
            'name' => 'Laptop Baru',
            'description' => 'Diperbarui',
            'is_active' => false,
        ]);

        $response->assertRedirect(route('maintenance-categories.index'));
        $this->assertDatabaseHas('maintenance_categories', [
            'id' => $category->id,
            'name' => 'Laptop Baru',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_destroy_category(): void
    {
        $admin = $this->makeUser('admin');
        $category = MaintenanceCategory::factory()->create();

        $response = $this->actingAs($admin)->delete(route('maintenance-categories.destroy', $category));

        $response->assertRedirect(route('maintenance-categories.index'));
        $this->assertDatabaseMissing('maintenance_categories', ['id' => $category->id]);
    }

    // ── Validation ──────────────────────────────────────────────────────

    public function test_store_requires_name(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post(route('maintenance-categories.store'), [
            'description' => 'Tanpa nama',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('maintenance_categories', ['description' => 'Tanpa nama']);
    }

    public function test_store_rejects_name_over_255_chars(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->post(route('maintenance-categories.store'), [
            'name' => str_repeat('a', 256),
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame(0, MaintenanceCategory::whereRaw('length(name) > 255')->count());
    }

    public function test_update_rejects_duplicate_name(): void
    {
        $admin = $this->makeUser('admin');
        $original = MaintenanceCategory::factory()->create(['name' => 'Kursi', 'slug' => 'kursi']);
        $other = MaintenanceCategory::factory()->create(['name' => 'Meja', 'slug' => 'meja']);

        $response = $this->actingAs($admin)->put(route('maintenance-categories.update', $other), [
            'name' => 'Kursi',
        ]);

        $response->assertSessionHasErrors('name');
        $original->refresh();
        $this->assertEquals('Kursi', $original->name);
    }

    // ── Slug integrity ──────────────────────────────────────────────────

    public function test_storing_duplicate_name_produces_unique_slug(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post(route('maintenance-categories.store'), ['name' => 'Kipas']);
        $this->actingAs($admin)->post(route('maintenance-categories.store'), ['name' => 'Kipas']);

        $slugs = MaintenanceCategory::where('name', 'Kipas')->pluck('slug')->sort()->values()->all();
        $this->assertSame(['kipas', 'kipas-2'], $slugs);
        $this->assertSame(2, MaintenanceCategory::where('name', 'Kipas')->count());
    }
}
