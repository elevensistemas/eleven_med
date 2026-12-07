<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('patients') && !Schema::hasColumn('patients', 'cuil')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->string('cuil', 30)->nullable()->after('dni');
            });
        }

        if (!Schema::hasTable('patient_prescriptions')) {
            Schema::create('patient_prescriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
                $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('prescription_date');
                $table->string('prescription_type', 60)->default('Medicamento / Colirio');
                $table->text('medications');
                $table->string('diagnosis')->nullable();
                $table->text('notes')->nullable();
                $table->string('platform', 40)->default('RCTA');
                $table->string('external_code', 120)->nullable();
                $table->string('external_url', 500)->nullable();
                $table->string('file_path')->nullable();
                $table->string('file_type', 20)->nullable();
                $table->string('original_name')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_prescriptions');

        if (Schema::hasTable('patients') && Schema::hasColumn('patients', 'cuil')) {
            Schema::table('patients', function (Blueprint $table) {
                $table->dropColumn('cuil');
            });
        }
    }
};

