<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_assignment_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_assignment_id')
                ->constrained('equipment_assignments')
                ->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('storage_path');
            $table->string('original_name');
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_current')->default(true);
            $table->timestamps();
            $table->unique(
                ['equipment_assignment_id', 'type'],
                'eq_assign_docs_assignment_type_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_assignment_documents');
    }
};
