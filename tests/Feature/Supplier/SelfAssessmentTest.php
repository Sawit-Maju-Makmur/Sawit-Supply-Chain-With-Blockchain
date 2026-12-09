<?php

namespace Tests\Feature\Supplier;

use App\Models\AssessmentQuestion;
use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function makeLahan(Supplier $supplier, string $nama = 'Kebun Berkah'): Lahan
    {
        $this->completeProfile($supplier);

        return Lahan::create([
            'supplier_id'  => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun'   => $nama,
            'lokasi'       => 'Kab. Kampar, Riau',
            'luas_ha'      => 4.5,
            'status_lahan' => 'SHM',
        ]);
    }

    private function completeProfile(Supplier $supplier): void
    {
        $supplier->update([
            'name' => $supplier->name ?: 'Pemasok Sawit',
            'type' => $supplier->type ?: 'mandiri',
            'address' => $supplier->address ?: 'Jl. Sawit Raya',
            'regency' => $supplier->regency ?: 'Kampar',
        ]);
    }

    private function validAssessmentData(array $overrides = []): array
    {
        $answers = [
            'legalitas_lahan' => 'ya',
            'koordinat_kebun' => 'ya',
            'catatan_panen' => 'ya',
            'nota_pengiriman' => 'ya',
            'asal_bibit' => 'ya',
            'tanpa_bakar' => 'ya',
            'tanpa_deforestasi' => 'ya',
            'pestisida_aman' => 'ya',
            'pupuk_berimbang' => 'ya',
            'sempadan_air' => 'ya',
            'pengelolaan_limbah' => 'ya',
            'apd_pekerja' => 'ya',
            'tanpa_pekerja_anak' => 'ya',
            'anggota_kelompok' => 'ya',
            'sertifikasi' => 'ya',
        ];

        return array_merge([
            'nama_petani' => 'Pak Tani Sawit',
            'nama_kebun' => 'Kebun Berkah',
            'lokasi' => 'Kab. Kampar, Riau',
            'luas_lahan' => 4.5,
            'tahun_tanam' => 2018,
            'catatan' => 'Kebun percontohan',
            'answers' => $answers,
        ], $overrides);
    }

    private function completeSupplierProfile(Supplier $supplier): void
    {
        $this->completeProfile($supplier);
        $supplier->update([
            'name' => 'Pak Tani Sawit',
            'type' => 'mandiri',
            'address' => 'Jl. Sawit Jaya No. 1',
            'regency' => 'Kampar',
        ]);
    }

    private function makeSupplierOperable(Supplier $supplier): Lahan
    {
        $this->completeSupplierProfile($supplier);
        $supplier->update(['status' => Supplier::STATUS_ACTIVE]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Berkah',
            'lokasi' => 'Kab. Kampar, Riau',
            'luas_ha' => 4.5,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'status' => 'approved',
            'file_path' => 'certificate.pdf',
        ]);

        return $lahan;
    }

    public function test_pemasok_can_view_index_and_create_form_when_operable(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $this->makeSupplierOperable($supplier);

        $this->actingAs($user)
            ->get(route('assessments.index'))
            ->assertOk()
            ->assertSee('Self-Assessment');

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Formulir Mandiri');
    }

    public function test_pemasok_can_submit_and_view_assessment(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $lahan = $this->makeSupplierOperable($supplier);

        $lahan = $this->makeLahan($supplier);
        $data = $this->validAssessmentData(['lahan_id' => $lahan->id]);

        $response = $this->actingAs($user)
            ->post(route('assessments.store'), $data);

        $assessment = SelfAssessment::first();
        $this->assertNotNull($assessment);
        $this->assertEquals($supplier->id, $assessment->supplier_id);
        $this->assertEquals($user->id, $assessment->user_id);
        $this->assertEquals($lahan->id, $assessment->lahan_id);
        $this->assertEquals(100.0, (float) $assessment->percentage);
        $this->assertEquals('Tinggi', $assessment->level);

        $response->assertRedirect(route('assessments.show', $assessment))
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->get(route('assessments.show', $assessment))
            ->assertOk()
            ->assertSee('Kebun Berkah')
            ->assertSee('Tinggi')
            ->assertSee('100%');
    }

    public function test_supplier_with_pending_legal_documents_can_retake_assessment_without_becoming_operable(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $this->completeSupplierProfile($supplier);
        $answers = array_fill_keys(array_keys($this->validAssessmentData()['answers']), 'tidak');
        $previousData = $this->validAssessmentData(['answers' => $answers]);
        $previousResult = SelfAssessment::calculate($answers);
        $previousAssessment = SelfAssessment::create(array_merge(
            $previousData,
            $previousResult,
            ['supplier_id' => $supplier->id, 'user_id' => $user->id]
        ));
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun pending',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahan->id, 'status' => 'pending']);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('mengisi ulang self-assessment untuk memperbaiki skor');

        $response = $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData(['lahan_id' => $lahan->id]))
            ->assertSessionHas('success');

        $latestAssessment = $supplier->fresh()->latestSelfAssessment;
        $this->assertDatabaseCount('self_assessments', 2);
        $this->assertNotNull($latestAssessment);
        $this->assertNotEquals($previousAssessment->id, $latestAssessment->id);
        $this->assertGreaterThan((float) $previousAssessment->percentage, (float) $latestAssessment->percentage);
        $this->assertFalse($supplier->fresh()->isActive());
        $response->assertRedirect(route('assessments.show', $latestAssessment));
    }

    public function test_supplier_can_assess_after_approved_document_replaces_a_rejected_version(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $this->completeSupplierProfile($supplier);
        $supplier->update(['status' => Supplier::STATUS_ACTIVE]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun dokumen terbaru',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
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

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Formulir Mandiri');
    }

    public function test_incomplete_profile_and_missing_lahan_block_assessment(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $supplier->update(['address' => null, 'regency' => null]);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertRedirect(route('pemasok.profile.edit'))
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData())
            ->assertRedirect(route('pemasok.profile.edit'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('self_assessments', 0);

        $this->completeSupplierProfile($supplier);
        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertRedirect(route('lahan.create'))
            ->assertSessionHas('error');

        $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData(['lahan_id' => 999]))
            ->assertRedirect(route('lahan.create'))
            ->assertSessionHas('error');
    }

    public function test_assessment_uses_only_the_supplier_owned_lahan_and_stores_its_snapshot(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $this->completeSupplierProfile($supplier);

        $ownLahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Resmi',
            'lokasi' => 'Desa Tapung, Kampar',
            'luas_ha' => 8.25,
            'status_lahan' => 'SHM',
        ]);
        $otherSupplier = Supplier::factory()->create();
        $otherLahan = Lahan::create([
            'supplier_id' => $otherSupplier->id,
            'nama_pemasok' => $otherSupplier->name,
            'nama_kebun' => 'Kebun Rahasia',
            'lokasi' => 'Rokan Hulu',
            'luas_ha' => 50,
            'status_lahan' => 'HGU',
        ]);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Kebun Resmi')
            ->assertSee('Desa Tapung, Kampar')
            ->assertDontSee('Kebun Rahasia');

        $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData([
                'lahan_id' => $otherLahan->id,
                'nama_petani' => 'Nama Palsu',
                'nama_kebun' => 'Kebun Palsu',
                'lokasi' => 'Lokasi Palsu',
                'luas_lahan' => 999,
            ]))
            ->assertForbidden();

        $response = $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData([
                'lahan_id' => $ownLahan->id,
                'nama_petani' => 'Nama Palsu',
                'nama_kebun' => 'Kebun Palsu',
                'lokasi' => 'Lokasi Palsu',
                'luas_lahan' => 999,
            ]));

        $assessment = SelfAssessment::query()->firstOrFail();
        $response->assertRedirect(route('assessments.show', $assessment));
        $this->assertSame($ownLahan->id, $assessment->lahan_id);
        $this->assertSame($supplier->name, $assessment->nama_petani);
        $this->assertSame($ownLahan->nama_kebun, $assessment->nama_kebun);
        $this->assertEquals($ownLahan->luas_ha, (float) $assessment->luas_lahan);
        $this->assertSame($ownLahan->lokasi, $assessment->lokasi);
    }

    public function test_pemasok_cannot_view_or_delete_other_supplier_assessment(): void
    {
        $userA = User::factory()->create(['role' => 'pemasok']);
        $supplierA = $userA->ensureSupplier();

        $userB = User::factory()->create(['role' => 'pemasok']);
        $supplierB = $userB->ensureSupplier();

        $lahanB = $this->makeLahan($supplierB);
        $assessmentB = SelfAssessment::submit([
            'supplier_id' => $supplierB->id,
            'lahan_id'    => $lahanB->id,
            'user_id'     => $userB->id,
        ], $this->validAssessmentData()['answers']);

        // User A accessing User B's assessment gets 404
        $this->actingAs($userA)
            ->get(route('assessments.show', $assessmentB))
            ->assertNotFound();

        $this->actingAs($userA)
            ->delete(route('assessments.destroy', $assessmentB))
            ->assertNotFound();
    }

    public function test_non_pemasok_cannot_access_assessment_routes(): void
    {
        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->get(route('assessments.index'))
            ->assertForbidden();

        $this->actingAs($officer)
            ->get(route('assessments.create'))
            ->assertForbidden();
    }

    public function test_pemasok_can_delete_their_own_assessment(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();

        $lahan = $this->makeLahan($supplier);
        $assessment = SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'lahan_id'    => $lahan->id,
            'user_id'     => $user->id,
        ], $this->validAssessmentData()['answers']);

        $this->actingAs($user)
            ->delete(route('assessments.destroy', $assessment))
            ->assertRedirect(route('assessments.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('self_assessments', ['id' => $assessment->id]);
    }

    public function test_create_form_hanya_menampilkan_kebun_milik_pemasok_sendiri(): void
    {
        $userA = User::factory()->create(['role' => 'pemasok']);
        $supplierA = $userA->ensureSupplier();
        $userB = User::factory()->create(['role' => 'pemasok']);
        $supplierB = $userB->ensureSupplier();

        $this->makeLahan($supplierA, 'Kebun Milik A');
        $this->makeLahan($supplierB, 'Kebun Milik B');

        $this->actingAs($userA)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertSee('Kebun Milik A')
            ->assertDontSee('Kebun Milik B');
    }

    public function test_pemasok_tidak_bisa_memakai_kebun_milik_pemasok_lain(): void
    {
        $userA = User::factory()->create(['role' => 'pemasok']);
        $supplierA = $userA->ensureSupplier();
        $this->makeLahan($supplierA);
        $supplierB = User::factory()->create(['role' => 'pemasok'])->ensureSupplier();
        $lahanB = $this->makeLahan($supplierB);

        $this->actingAs($userA)
            ->post(route('assessments.store'), $this->validAssessmentData(['lahan_id' => $lahanB->id]))
            ->assertForbidden();

        $this->assertDatabaseCount('self_assessments', 0);
    }

    public function test_lahan_id_wajib_diisi(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $this->makeLahan($supplier);

        $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData())
            ->assertSessionHasErrors('lahan_id');
    }

    public function test_pertanyaan_awal_tersimpan_di_tabel_assessment_questions(): void
    {
        $this->assertDatabaseCount('assessment_questions', 15);
        $this->assertDatabaseHas('assessment_questions', [
            'question_key' => 'tanpa_bakar',
            'category'     => 'lingkungan',
            'is_active'    => true,
        ]);
    }

    public function test_jawaban_tersimpan_per_pertanyaan_di_tabel_self_assessment_answers(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $lahan = $this->makeLahan($supplier);

        $answers = $this->validAssessmentData()['answers'];
        $answers['tanpa_bakar'] = 'sebagian';

        $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData(['lahan_id' => $lahan->id, 'answers' => $answers]))
            ->assertSessionHasNoErrors();

        $assessment = SelfAssessment::firstOrFail();
        $this->assertDatabaseCount('self_assessment_answers', 15);

        $question = AssessmentQuestion::where('question_key', 'tanpa_bakar')->firstOrFail();
        $this->assertDatabaseHas('self_assessment_answers', [
            'self_assessment_id'     => $assessment->id,
            'assessment_question_id' => $question->id,
            'answer'                 => 'sebagian',
            'score'                  => 1,
        ]);

        // 14 x 2 poin + 1 poin = 29 dari 30
        $this->assertEquals(29, $assessment->total_score);
        $this->assertEquals(30, $assessment->max_score);
    }

    public function test_pertanyaan_nonaktif_tidak_tampil_dan_tidak_wajib_dijawab(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $lahan = $this->makeLahan($supplier);

        AssessmentQuestion::where('question_key', 'sertifikasi')->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('assessments.create'))
            ->assertOk()
            ->assertDontSee('Memiliki atau sedang mengikuti sertifikasi');

        $answers = $this->validAssessmentData()['answers'];
        unset($answers['sertifikasi']);

        $this->actingAs($user)
            ->post(route('assessments.store'), $this->validAssessmentData(['lahan_id' => $lahan->id, 'answers' => $answers]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('self_assessment_answers', 14);
        $this->assertEquals(28, SelfAssessment::firstOrFail()->max_score);
    }

    public function test_hapus_self_assessment_ikut_menghapus_jawabannya(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $lahan = $this->makeLahan($supplier);

        $assessment = SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'lahan_id'    => $lahan->id,
            'user_id'     => $user->id,
        ], $this->validAssessmentData()['answers']);

        $this->assertDatabaseCount('self_assessment_answers', 15);

        $this->actingAs($user)->delete(route('assessments.destroy', $assessment));

        $this->assertDatabaseCount('self_assessment_answers', 0);
    }
}
