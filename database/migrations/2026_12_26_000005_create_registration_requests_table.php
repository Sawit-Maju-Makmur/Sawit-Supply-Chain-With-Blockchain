<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('registration_requests')) {
            Schema::create('registration_requests', function (Blueprint $table) {
                $table->id();
                $table->string('token_hash', 64)->unique();
                $table->string('name');
                $table->string('email')->index();
                $table->string('phone', 20)->nullable();
                $table->json('payload')->nullable();
                $table->string('password_hash');
                $table->string('channel', 16)->nullable();
                $table->string('code_hash')->nullable();
                $table->timestamp('code_expires_at')->nullable();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('last_sent_at')->nullable();
                $table->unsignedTinyInteger('sends_count')->default(0);
                $table->timestamp('expires_at')->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_requests');
    }
};
