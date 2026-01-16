<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recent_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('origin_code');
            $table->string('origin_name');
            $table->string('origin_city');
            $table->string('origin_country');
            $table->string('destination_code');
            $table->string('destination_name');
            $table->string('destination_city');
            $table->string('destination_country');
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recent_searches');
    }
};
