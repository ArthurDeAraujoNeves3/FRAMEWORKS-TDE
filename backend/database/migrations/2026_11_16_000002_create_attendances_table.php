<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['family_id', 'date']);
            $table->index('date');
        });

        Schema::create('attendance_member', function (Blueprint $table) {
            $table->foreignId('attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->boolean('present');

            $table->primary(['attendance_id', 'member_id']);
            $table->index(['member_id', 'present']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_member');
        Schema::dropIfExists('attendances');
    }
};
