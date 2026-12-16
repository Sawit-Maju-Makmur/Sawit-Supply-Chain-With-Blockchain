<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('batch_issues')) {
            return;
        }

        Schema::create('batch_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengiriman_tbs_id')->constrained('pengiriman_tbs')->cascadeOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('category', 40);
            $table->string('severity', 20);
            $table->string('title', 150);
            $table->text('description');
            $table->string('status', 20)->default('open');
            $table->text('supplier_response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->string('blockchain_tx')->nullable();
            $table->string('blockchain_status')->nullable();
            $table->timestamp('blockchain_confirmed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batch_issues');
    }
};
