<?php

namespace Tests\Feature\Management;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditReportSelectorTest extends TestCase
{
    use RefreshDatabase;

    private function verifiedUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'email_verified_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('management.reports.selector'))
            ->assertRedirect(route('login'));
    }

    public function test_pemasok_and_sustainability_officer_receive_403(): void
    {
        $this->actingAs($this->verifiedUser('pemasok'))
            ->get(route('management.reports.selector'))
            ->assertForbidden();

        $this->actingAs($this->verifiedUser('sustainability_officer'))
            ->get(route('management.reports.selector'))
            ->assertForbidden();
    }

    public function test_management_sees_exactly_two_report_buttons_and_both_targets_open(): void
    {
        $manager = $this->verifiedUser('management');

        $response = $this->actingAs($manager)
            ->get(route('management.reports.selector'));

        $response->assertOk()
            ->assertSee('Laporan audit')
            ->assertSee('Laporan Interaktif')
            ->assertSee('Dokumen Audit Tercatat')
            ->assertSee(route('management.reports.index'), false)
            ->assertSee(route('management.reports-mine.index'), false);

        // Pastikan kedua tombol membuka halaman tujuan masing-masing dengan status 200
        $this->actingAs($manager)
            ->get(route('management.reports.index'))
            ->assertOk();

        $this->actingAs($manager)
            ->get(route('management.reports-mine.index'))
            ->assertOk();
    }

    public function test_missing_route_disables_button_without_error(): void
    {
        $manager = $this->verifiedUser('management');
        $this->actingAs($manager);

        $html = view('management.reports-selector.index', [
            'teamRouteName' => 'management.route-tidak-ada-tim',
            'mineRouteName' => 'management.route-tidak-ada-saya',
        ])->render();

        $this->assertStringContainsString('Laporan Interaktif (Belum tersedia)', $html);
        $this->assertStringContainsString('Dokumen Audit Tercatat (Belum tersedia)', $html);
        $this->assertStringContainsString('disabled', $html);
    }
}
