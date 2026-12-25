<?php

namespace Tests\Feature\Supplier;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupplierDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_can_upload_and_download_a_legal_document_for_its_plot(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Saya',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);

        $this->actingAs($user)
            ->post(route('pemasok.documents.store', $lahan), [
                'type' => 'ISPO',
                'expires_at' => today()->addYear()->toDateString(),
                'file' => UploadedFile::fake()->create('sertifikat.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('pemasok.documents.index'))
            ->assertSessionHas('success');

        $document = Document::query()->sole();
        $this->assertSame('pending', $document->status);
        $this->assertSame('sertifikat.pdf', $document->original_filename);
        Storage::disk('local')->assertExists($document->file_path);

        $this->actingAs($user)
            ->get(route('pemasok.documents.index'))
            ->assertOk()
            ->assertSee('Dokumen Legalitas')
            ->assertSee('ISPO')
            ->assertSee('sertifikat.pdf');

        $this->actingAs($user)
            ->get(route('pemasok.documents.download', $document))
            ->assertDownload('sertifikat.pdf');
    }

    public function test_supplier_can_upload_multiple_certificates_for_one_plot(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Saya',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);

        $this->actingAs($user)
            ->post(route('pemasok.documents.store', $lahan), [
                'documents' => [
                    [
                        'type' => 'ISPO',
                        'expires_at' => today()->addYear()->toDateString(),
                        'file' => UploadedFile::fake()->create('ispo.pdf', 100, 'application/pdf'),
                    ],
                    [
                        'type' => 'RSPO',
                        'expires_at' => today()->addYears(2)->toDateString(),
                        'file' => UploadedFile::fake()->create('rspo.pdf', 120, 'application/pdf'),
                    ],
                ],
            ])
            ->assertRedirect(route('pemasok.documents.index'))
            ->assertSessionHas('success', '2 dokumen berhasil dikirim dan menunggu pemeriksaan.');

        $documents = Document::query()->orderBy('id')->get();
        $this->assertCount(2, $documents);
        $this->assertSame(['ISPO', 'RSPO'], $documents->pluck('type')->all());
        $this->assertSame(['ispo.pdf', 'rspo.pdf'], $documents->pluck('original_filename')->all());
        $this->assertSame(['pending', 'pending'], $documents->pluck('status')->all());
        foreach ($documents as $document) {
            Storage::disk('local')->assertExists($document->file_path);
        }

        $this->actingAs($user)
            ->get(route('pemasok.documents.index'))
            ->assertOk()
            ->assertSee('Tambah sertifikat')
            ->assertSee('document.addEventListener', false)
            ->assertSee('<select name="documents[0][type]"', false)
            ->assertSee('<select name="documents[__INDEX__][type]"', false)
            ->assertDontSee('<input name="documents[0][type]"', false)
            ->assertSee('Pilih jenis dokumen')
            ->assertSee('ispo.pdf')
            ->assertSee('rspo.pdf');
    }

    public function test_supplier_cannot_submit_an_unlisted_document_type(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Saya',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);

        $this->actingAs($user)
            ->post(route('pemasok.documents.store', $lahan), [
                'documents' => [[
                    'type' => 'Dokumen bebas',
                    'file' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                ]],
            ])
            ->assertSessionHasErrors('documents.0.type');

        $this->assertDatabaseCount('documents', 0);
    }

    public function test_documents_page_shows_only_the_latest_submission_for_each_certificate_type(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Saya',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);

        Document::factory()->create([
            'lahan_id' => $lahan->id,
            'type' => 'ISPO',
            'status' => 'rejected',
            'review_notes' => 'Berkas lama tidak lengkap.',
            'original_filename' => 'ispo-ditolak.pdf',
        ]);
        Document::factory()->create([
            'lahan_id' => $lahan->id,
            'type' => 'ispo',
            'status' => 'approved',
            'original_filename' => 'ispo-disetujui.pdf',
        ]);
        Document::factory()->create([
            'lahan_id' => $lahan->id,
            'type' => 'RSPO',
            'status' => 'pending',
            'original_filename' => 'rspo-menunggu.pdf',
        ]);

        $this->actingAs($user)
            ->get(route('pemasok.documents.index'))
            ->assertOk()
            ->assertSee('ispo-disetujui.pdf')
            ->assertSee('Status: Disetujui')
            ->assertSee('rspo-menunggu.pdf')
            ->assertDontSee('ispo-ditolak.pdf')
            ->assertDontSee('Berkas lama tidak lengkap.');

        $this->assertDatabaseCount('documents', 3);
    }

    public function test_supplier_cannot_upload_or_download_another_suppliers_document(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'pemasok']);
        Supplier::factory()->create(['user_id' => $user->id]);
        $otherSupplier = Supplier::factory()->create();
        $lahan = Lahan::create([
            'supplier_id' => $otherSupplier->id,
            'nama_pemasok' => $otherSupplier->name,
            'nama_kebun' => 'Plot Lain',
            'lokasi' => 'Siak',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);
        $path = 'legal-documents/'.$otherSupplier->id.'/other.pdf';
        Storage::disk('local')->put($path, 'legal certificate');
        $document = Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'ISPO',
            'file_path' => $path,
            'original_filename' => 'other.pdf',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->post(route('pemasok.documents.store', $lahan), [])
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('pemasok.documents.download', $document))
            ->assertNotFound();

        $this->assertDatabaseCount('documents', 1);
    }
}
