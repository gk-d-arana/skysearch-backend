<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('email');
            $table->string('origin_code');
            $table->string('destination_code');
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->decimal('target_price', 10, 2);
            $table->string('currency', 3);
            $table->boolean('active')->default(true);
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_alerts');
    }
};
