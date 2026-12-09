<?php

namespace Tests\Feature;

use App\Models\Users\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsInspectionsRemovalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RoleSeeder::class);

        return User::factory()->create(['role_id' => 1, 'account_status' => 'active']);
    }

    public function test_settings_and_inspections_pages_routes_and_navigation_are_removed(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')->get('/admin/pengaturan')->assertStatus(404);
        $this->actingAs($admin, 'web')->get('/admin/cek-tes')->assertStatus(404);

        $rendered = $this->actingAs($admin, 'web')->get(route('admin.dashboard'))->assertStatus(200);
        $rendered->assertDontSee('Pengaturan');
        $rendered->assertDontSee('Cek & Tes');
        $rendered->assertDontSee('Cek &amp; Tes');
        $rendered->assertDontSee('admin.settings');
        $rendered->assertDontSee('admin.inspections');

        $this->assertFalse(app('router')->has('admin.settings'));
        $this->assertFalse(app('router')->has('admin.inspections'));
    }

    public function test_removed_fee_warranty_payment_contact_placeholders_are_gone(): void
    {
        $admin = $this->admin();
        $rendered = $this->actingAs($admin, 'web')->get(route('admin.dashboard'))->assertStatus(200);
        $html = $rendered->getContent();

        // Admin layout no longer includes removed pages. Check rendered source references.
        $this->assertStringNotContainsString('admin/settings', $html);
        $this->assertStringNotContainsString('admin/inspections', $html);
    }

    public function test_whatsapp_uses_biteship_origin_contact_phone_and_normalizes_indonesian_number(): void
    {
        config(['services.tracking.origin.contact_phone' => '+62 812-3456-7890']);

        $response = $this->get(route('whatsapp', ['text' => 'Halo OLDI']));
        $response->assertStatus(302);

        $location = $response->headers->get('Location');
        $this->assertSame('https://wa.me/6281234567890?text='.rawurlencode('Halo OLDI'), $location);
    }

    public function test_whatsapp_uses_local_zero_prefixed_phone_and_no_hardcoded_fallback(): void
    {
        config(['services.tracking.origin.contact_phone' => '0812 3456 7890']);
        $this->get(route('whatsapp'))->assertRedirect('https://wa.me/6281234567890?text='.rawurlencode('Halo OLDI, saya ingin bertanya.'));

        config(['services.tracking.origin.contact_phone' => '']);
        $location = $this->get(route('whatsapp'))->headers->get('Location');
        $this->assertSame('https://wa.me/?text='.rawurlencode('Halo OLDI, saya ingin bertanya.'), $location);
        $this->assertStringNotContainsString('6281234567890', (string) $location);
    }

    public function test_admin_selects_have_explicit_readable_option_colors(): void
    {
        $css = file_get_contents(public_path('css/admin.css'));
        $this->assertStringContainsString('.admin select { background-color: var(--panel2); color: var(--text); }', $css);
        $this->assertStringContainsString('.admin select option { background-color: var(--panel); color: var(--text); }', $css);
    }

    public function test_removed_placeholder_source_is_not_present(): void
    {
        $adminDirectory = resource_path('views/admin');
        $this->assertFileDoesNotExist($adminDirectory.'/settings.blade.php');
        $this->assertFileDoesNotExist($adminDirectory.'/inspections.blade.php');
    }
}
