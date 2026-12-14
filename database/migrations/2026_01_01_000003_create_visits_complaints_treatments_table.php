<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->string('visit_code')->unique();
            $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['umum', 'kecantikan']);
            $table->enum('beauty_customer_type', ['member', 'non_member'])->nullable();
            $table->unsignedInteger('queue_number')->default(1);
            $table->enum('status', ['antri', 'pemeriksaan', 'resep', 'rujukan', 'pembayaran', 'selesai'])->default('antri');
            $table->dateTime('visited_at');
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('visited_at');
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('complaint_text');
            $table->json('vital_signs')->nullable();
            $table->text('diagnosis')->nullable();
            $table->timestamps();
        });

        Schema::create('treatments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action_name');
            $table->text('description')->nullable();
            $table->decimal('fee', 12, 2)->default(0);
            $table->text('final_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatments');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('visits');
    }
};
