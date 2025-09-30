<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discount_audits', function (Blueprint $table) {
            $table->id();
            $table->morphs('user');
            $table->string('reference')->unique();
            $table->decimal('original_amount', 12, 4);
            $table->decimal('discount_amount', 12, 4);
            $table->decimal('final_amount', 12, 4);
            $table->json('breakdown')->nullable();
            $table->json('context')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discount_audits');
    }
};
