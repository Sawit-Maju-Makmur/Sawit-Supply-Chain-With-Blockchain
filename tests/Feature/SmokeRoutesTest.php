<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentQuestion;
use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SmokeRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function seedMinimalDomainData(): User
    {
        $pemasok = User::factory()->create(['role' => 'pemasok']);

        $supplier = Supplier::factory()->create([
            'user_id' => $pemasok->id,
            'name'    => 'Koperasi Sawit Sejahtera',
            'type'    => 'mandiri',
            'address' => 'Jl. Lintas Riau No. 1',
            'regency' => 'Kampar',
            'status'  => Supplier::STATUS_ACTIVE,
        ]);

        $lahan = Lahan::create([
            'supplier_id'  => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun'   => 'Kebun Blok A',
            'lokasi'       => 'Kec. Tapung, Kampar',
            'luas_ha'      => 5.50,
            'status_lahan' => 'SHM',
        ]);

        Document::create([
            'lahan_id'  => $lahan->id,
            'type'      => 'SHM',
            'status'    => 'approved',
            'file_path' => 'documents/shm-dummy.pdf',
        ]);

        $answers = array_fill_keys(
            AssessmentQuestion::active()->pluck('question_key')->all(),
            'ya'
        );

        SelfAssessment::submit([
            'supplier_id' => $supplier->id,
            'user_id'     => $pemasok->id,
            'lahan_id'    => $lahan->id,
            'tahun_tanam' => 2018,
        ], $answers);

        $harvest = Harvest::create([
            'supplier_id'     => $supplier->id,
            'lahan_id'        => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'tanggal_panen'   => now()->toDateString(),
            'jumlah_kg'       => 1200,
            'qr_token'        => 'smoke-qr-token-001',
        ]);

        PengirimanTbs::create([
            'supplier_id'       => $supplier->id,
            'lahan_id'          => $lahan->id,
            'harvest_id'        => $harvest->id,
            'kode_batch'        => 'TBS-SMOKE-001',
            'tanggal_panen'     => now()->toDateString(),
            'berat_tbs_kg'      => 1200,
            'status_pengiriman' => 'dipanen',
        ]);

        AssessmentCriterion::create([
            'category'  => AssessmentCriterion::CATEGORY_TRACEABILITY,
            'name'      => 'Kriteria Smoke Test',
            'weight'    => 100,
            'is_active' => true,
        ]);

        return $pemasok;
    }

    /**
     * @return list<string>
     */
    private function parameterlessGetUrisForRole(string $role): array
    {
        $excludedNames = [
            'verification.notice',
            'password.confirm',
            'storage.local',
        ];

        $uris = [];

        /** @var IlluminateRoute $route */
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $uri = $route->uri();
            if (str_contains($uri, '{')) {
                continue;
            }

            if (in_array($route->getName(), $excludedNames, true)) {
                continue;
            }

            $middlewares = $route->gatherMiddleware();
            if (in_array('guest', $middlewares, true)) {
                continue;
            }

            if (! in_array('web', $middlewares, true)) {
                continue;
            }

            $allowedRoles = [];
            foreach ($middlewares as $mw) {
                if (str_starts_with($mw, 'role:')) {
                    $allowedRoles = array_merge($allowedRoles, explode(',', substr($mw, 5)));
                } elseif (str_starts_with($mw, EnsureUserHasRole::class.':')) {
                    $allowedRoles = array_merge($allowedRoles, explode(',', substr($mw, strlen(EnsureUserHasRole::class) + 1)));
                }
            }

            if ($allowedRoles !== [] && ! in_array($role, $allowedRoles, true)) {
                continue;
            }

            $uris[] = $uri === '/' ? '/' : '/'.ltrim($uri, '/');
        }

        return array_values(array_unique($uris));
    }

    public static function roleProvider(): array
    {
        return [
            'pemasok'                => ['pemasok'],
            'sustainability_officer' => ['sustainability_officer'],
            'management'             => ['management'],
            'eksportir_importir'     => ['eksportir_importir'],
        ];
    }

    #[DataProvider('roleProvider')]
    public function test_all_parameterless_get_routes_for_role_do_not_return_5xx(string $role): void
    {
        $pemasok = $this->seedMinimalDomainData();
        $user = $role === 'pemasok'
            ? $pemasok
            : User::factory()->create(['role' => $role]);

        $uris = $this->parameterlessGetUrisForRole($role);
        $this->assertNotEmpty($uris, "Tidak ada route GET ditemukan untuk role {$role}.");

        foreach ($uris as $uri) {
            $response = $this->actingAs($user)->get($uri);
            $status = $response->getStatusCode();

            $this->assertLessThan(
                500,
                $status,
                "Route GET {$uri} untuk role {$role} mengembalikan status server error {$status}."
            );
            $this->assertContains(
                $status,
                [200, 302],
                "Route GET {$uri} untuk role {$role} mengembalikan status {$status} yang tidak diharapkan."
            );
        }
    }

    public function test_self_assessment_create_renders_radios_matching_active_questions(): void
    {
        $pemasok = $this->seedMinimalDomainData();

        $activeQuestions = AssessmentQuestion::active()->ordered()->get();
        $optionCount = count(config('assessment.options'));

        $response = $this->actingAs($pemasok)->get(route('assessments.create'));
        $response->assertOk();

        $html = $response->getContent();
        preg_match_all('/<input[^>]+type="radio"[^>]+name="answers\[([^\]]+)\]"/', $html, $matches);

        $this->assertCount(
            $activeQuestions->count() * $optionCount,
            $matches[0],
            'Jumlah total input radio harus sama dengan jumlah pertanyaan aktif dikali jumlah opsi.'
        );
        $this->assertCount(
            $activeQuestions->count(),
            array_unique($matches[1]),
            'Jumlah grup pertanyaan radio harus sama dengan jumlah pertanyaan aktif.'
        );
    }
}
