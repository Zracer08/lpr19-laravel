<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airport_id')->constrained()->restrictOnDelete();
            $table->string('number', 10)->unique();
            $table->dateTime('departure_at');
            $table->integer('seats');
            $table->decimal('ticket_price', 10, 2);
            $table->boolean('is_international')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flights');
    }
};
