<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('admission_number', 60);
            $table->string('full_name', 180);
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('guardian_name', 180)->nullable();
            $table->string('guardian_phone', 40)->nullable();
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['school_id', 'admission_number']);
            $table->unique(['school_id', 'branch_id', 'id']);
            $table->foreign(['school_id', 'branch_id'])
                ->references(['school_id', 'id'])
                ->on('branches')
                ->restrictOnDelete();
            $table->index(['school_id', 'branch_id', 'status']);
            $table->index(['school_id', 'full_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
