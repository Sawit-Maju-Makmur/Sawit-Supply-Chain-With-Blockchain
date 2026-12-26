<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('report_logs')) {
            Schema::create('report_logs', function (Blueprint $table) {
                $table->id();
                $table->string('report_number', 50)->unique();
                $table->string('report_type', 40);             // supplier_report | sustainability_report | compliance_report
                $table->string('format', 10);                  // pdf | xlsx
                $table->json('filters')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('file_name');
                $table->unsignedInteger('record_count')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('report_logs');
    }
};
