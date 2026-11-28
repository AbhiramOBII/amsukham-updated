<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PolicyPagesTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Admin
    {
        return Admin::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_migration_creates_policy_settings(): void
    {
        foreach (array_keys(SiteSetting::POLICIES) as $key) {
            $this->assertDatabaseHas('site_settings', ['key' => $key, 'type' => 'richtext', 'group' => 'policies']);
        }
    }

    public function test_pages_show_default_content_when_not_set(): void
    {
        $this->get('/terms-of-service')->assertOk()->assertSee('Terms of Service');
        $this->get('/privacy-policy')->assertOk()->assertSee('Information We Collect');
        $this->get('/return-policy')->assertOk()->assertSee('Our Commitment');
    }

    public function test_settings_page_shows_policy_editors(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('Refund &amp; Return Policy', false)
            ->assertSee('name="policy_privacy"', false)
            ->assertSee('Start from current page text');
    }

    public function test_admin_can_save_policy_and_it_is_sanitized_and_shown(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->put(route('admin.settings.update'), [
                'policy_refund' => '<h2>New refund rules</h2><p onclick="steal()">Refunds in 3 days.</p><script>alert(1)</script>',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $saved = SiteSetting::where('key', 'policy_refund')->value('value');
        $this->assertSame('<h2>New refund rules</h2><p>Refunds in 3 days.</p>', $saved);

        $this->get('/return-policy')
            ->assertOk()
            ->assertSee('<h2>New refund rules</h2>', false)
            ->assertDontSee('Our Commitment')
            ->assertDontSee('alert(1)', false);
    }

    public function test_clearing_policy_falls_back_to_default_content(): void
    {
        SiteSetting::where('key', 'policy_privacy')->update(['value' => '<p>Custom</p>']);
        SiteSetting::clearCache();

        $this->actingAs($this->admin(), 'admin')
            ->put(route('admin.settings.update'), ['policy_privacy' => ''])
            ->assertRedirect();

        $this->assertSame('', SiteSetting::where('key', 'policy_privacy')->value('value'));
        $this->get('/privacy-policy')->assertOk()->assertSee('Information We Collect');
    }

    public function test_output_is_sanitized_even_if_database_was_edited_directly(): void
    {
        SiteSetting::where('key', 'policy_terms')->update(['value' => '<p>Terms</p><img src=x onerror="alert(1)">']);
        SiteSetting::clearCache();

        $this->get('/terms-of-service')->assertOk()->assertSee('<p>Terms</p>', false)->assertDontSee('onerror', false);
    }
}
