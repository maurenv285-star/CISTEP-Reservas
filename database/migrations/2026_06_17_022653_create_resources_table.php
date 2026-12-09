<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('laboratory_type_id')->nullable()->constrained('laboratory_types')->nullOnDelete();
            $table->string('name');
            $table->string('type'); // laboratorio, equipo, sala
            $table->integer('capacity')->nullable();
            $table->string('location')->nullable();
            $table->string('status')->default('disponible'); // disponible, mantenimiento, inactivo
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resources');
    }
};
