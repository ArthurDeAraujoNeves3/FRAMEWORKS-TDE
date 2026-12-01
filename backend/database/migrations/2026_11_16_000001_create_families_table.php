<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('code', 5)->unique();
            $table->string('public_token', 40)->unique();
            $table->string('name');
            $table->string('cep', 8);
            $table->string('city');
            $table->string('street');
            $table->string('number', 20);
            $table->string('neighborhood');
            $table->string('reference')->nullable();
            $table->date('last_attendance_on')->nullable();
            $table->date('last_activity_on')->index();
            $table->timestamps();
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('relationship');
            $table->date('birth_date');
            $table->string('cpf', 11)->nullable();
            $table->string('phone', 11)->nullable();
            $table->string('education')->nullable();
            $table->boolean('is_responsible')->default(false);
            $table->boolean('participates')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('members');
        Schema::dropIfExists('families');
    }
};
