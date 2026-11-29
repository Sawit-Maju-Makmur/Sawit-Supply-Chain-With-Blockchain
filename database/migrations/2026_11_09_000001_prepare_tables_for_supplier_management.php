<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration PBI 9 (Kelola Data Pemasok) serta penyesuaian tabel pendukung.
 * Bersifat idempotent: hanya membuat tabel atau kolom yang belum ada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $t) {
                $t->string('role', 30)->nullable()->after('email');
            });
        }

        if (! Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $t) {
                $t->id();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('type', 20)->default('mandiri');       // mandiri | plasma | perusahaan
                $t->string('name');
                $t->string('nik', 16)->nullable();
                $t->string('npwp', 25)->nullable();
                $t->string('nib', 50)->nullable();
                $t->text('address')->nullable();
                $t->string('regency')->nullable();                // kabupaten
                $t->string('phone', 30)->nullable();
                $t->string('email')->nullable();
                $t->string('status', 20)->default('draft')->index(); // draft | active | inactive
                $t->text('deactivation_reason')->nullable();
                $t->timestamp('deactivated_at')->nullable();
                $t->timestamps();
                $t->softDeletes();
            });
        } else {
            Schema::table('suppliers', function (Blueprint $t) {
                if (! Schema::hasColumn('suppliers', 'regency')) {
                    $t->string('regency')->nullable();
                }
                if (! Schema::hasColumn('suppliers', 'status')) {
                    $t->string('status', 20)->default('draft')->index();
                }
                if (! Schema::hasColumn('suppliers', 'deactivation_reason')) {
                    $t->text('deactivation_reason')->nullable();
                }
                if (! Schema::hasColumn('suppliers', 'deactivated_at')) {
                    $t->timestamp('deactivated_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('lahans') && ! Schema::hasColumn('lahans', 'supplier_id')) {
            Schema::table('lahans', function (Blueprint $t) {
                $t->foreignId('supplier_id')->nullable()->after('id')->constrained('suppliers')->cascadeOnDelete();
            });
        }

        // Catatan: Model utama untuk lahan dan dokumen memakai tabel 'lahans' dan 'documents'.
        if (! Schema::hasTable('documents')) {
            Schema::create('documents', function (Blueprint $t) {
                $t->id();
                $t->foreignId('lahan_id')->nullable()->constrained('lahans')->cascadeOnDelete();
                $t->unsignedBigInteger('plot_id')->nullable();
                $t->string('type', 40)->default('SHM');
                $t->string('file_path')->nullable();
                $t->string('status', 20)->default('pending');   // pending | approved | rejected
                $t->date('expires_at')->nullable();
                $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('reviewed_at')->nullable();
                $t->text('review_notes')->nullable();
                $t->timestamps();
            });
        } else {
            Schema::table('documents', function (Blueprint $t) {
                if (! Schema::hasColumn('documents', 'file_path')) {
                    $t->string('file_path')->nullable();
                }
                if (! Schema::hasColumn('documents', 'reviewed_by')) {
                    $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('documents', 'reviewed_at')) {
                    $t->timestamp('reviewed_at')->nullable();
                }
                if (! Schema::hasColumn('documents', 'review_notes')) {
                    $t->text('review_notes')->nullable();
                }
            });
        }

        if (Schema::hasTable('self_assessments') && ! Schema::hasColumn('self_assessments', 'supplier_id')) {
            Schema::table('self_assessments', function (Blueprint $t) {
                $t->foreignId('supplier_id')->nullable()->after('id')->constrained('suppliers')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Tetap aman: tabel ini bisa dibagikan dengan PBI lain, jangan dihapus sembarangan.
    }
};

