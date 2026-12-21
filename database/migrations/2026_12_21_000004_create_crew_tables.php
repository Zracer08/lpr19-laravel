<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crew_members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('crew_member_flight', function (Blueprint $table) {
            $table->foreignId('crew_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('flight_id')->constrained()->cascadeOnDelete();
            $table->primary(['crew_member_id', 'flight_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_member_flight');
        Schema::dropIfExists('crew_members');
    }
};
