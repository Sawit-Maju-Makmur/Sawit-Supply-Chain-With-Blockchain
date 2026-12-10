<?php

namespace Tests\Feature\Officer;

use App\Models\AssessmentCriterion;
use App\Models\Document;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SustainabilityGovernanceTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_officer_can_save_criteria_when_active_weights_total_one_hundred_percent(): void
    {
        $officer = $this->userWithRole('sustainability_officer');

        $this->actingAs($officer)
            ->put(route('officer.criteria.update', 'sustainability'), [
                'category' => 'sustainability',
                'criteria' => [
                    ['name' => 'Tanpa deforestasi', 'description' => 'Indikator A', 'regulatory_reference' => 'Regulasi A', 'weight' => '60', 'active' => '1'],
                    ['name' => 'Perlindungan gambut', 'description' => 'Indikator B', 'regulatory_reference' => 'Regulasi B', 'weight' => '40', 'active' => '1'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('assessment_criteria', 2);
        $this->assertDatabaseHas('assessment_criteria', [
            'category' => AssessmentCriterion::CATEGORY_SUSTAINABILITY,
            'name' => 'Tanpa deforestasi',
            'weight' => 60,
            'updated_by' => $officer->id,
        ]);
    }

    public function test_criteria_save_is_rejected_when_active_weights_do_not_total_one_hundred_percent(): void
    {
        $this->actingAs($this->userWithRole('sustainability_officer'))
            ->from(route('officer.criteria.index'))
            ->put(route('officer.criteria.update', 'traceability'), [
                'category' => 'traceability',
                'criteria' => [
                    ['name' => 'Ketertelusuran kebun', 'weight' => '80', 'active' => '1'],
                ],
            ])
            ->assertRedirect(route('officer.criteria.index'))
            ->assertSessionHasErrors('criteria');

        $this->assertDatabaseCount('assessment_criteria', 0);
    }

    public function test_only_sustainability_officers_can_manage_criteria(): void
    {
        $management = $this->userWithRole('management');

        $this->actingAs($management)
            ->get(route('officer.criteria.index'))
            ->assertForbidden();
    }

    public function test_officer_can_open_criteria_settings(): void
    {
        $officer = $this->userWithRole('sustainability_officer');

        $this->actingAs($officer)
            ->get(route('officer.criteria.index'))
            ->assertOk()
            ->assertSee('Kriteria dan Bobot Asesmen')
            ->assertSee('Sustainability')
            ->assertSee('Traceability');
    }

    public function test_officer_document_review_page_returns_not_found(): void
    {
        $officer = $this->userWithRole('sustainability_officer');

        $this->actingAs($officer)
            ->get('/officer/documents')
            ->assertNotFound();
    }

    public function test_management_cannot_activate_supplier_without_valid_documents(): void
    {
        $management = $this->userWithRole('management');
        $supplier = Supplier::factory()->inactive()->create();

        $this->actingAs($management)
            ->patch(route('management.suppliers.status', $supplier), ['status' => 'active'])
            ->assertSessionHas('error');

        $this->assertSame(Supplier::STATUS_INACTIVE, $supplier->fresh()->status);
    }

    public function test_supplier_is_operable_only_when_every_submitted_document_is_approved_and_current(): void
    {
        $supplier = Supplier::factory()->create(['status' => Supplier::STATUS_ACTIVE]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Operasional',
            'lokasi' => 'Kampar',
            'luas_ha' => 3,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahan->id, 'status' => 'approved', 'file_path' => 'certificate.pdf']);

        $this->assertTrue($supplier->fresh()->isActive());

        $lahan->documents()->firstOrFail()->update(['expires_at' => today()->subDay()]);
        $this->assertFalse($supplier->fresh()->isActive());
        $lahan->documents()->firstOrFail()->update(['expires_at' => null]);

        Document::create(['lahan_id' => $lahan->id, 'status' => 'pending']);
        $this->assertFalse($supplier->fresh()->isActive());
    }

    public function test_approved_replacement_supersedes_older_rejected_document_of_same_type_and_lahan(): void
    {
        $supplier = Supplier::factory()->create(['status' => Supplier::STATUS_ACTIVE]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Dokumen Pengganti',
            'lokasi' => 'Kampar',
            'luas_ha' => 3,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'rejected',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'file_path' => 'certificate-replacement.pdf',
        ]);

        $this->assertTrue($supplier->fresh()->hasValidCertification());
        $this->assertTrue(Supplier::operable()->whereKey($supplier->id)->exists());
    }
}
