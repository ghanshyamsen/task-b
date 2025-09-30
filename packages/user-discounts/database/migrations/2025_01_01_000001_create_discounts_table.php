<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable()->unique();
            $table->text('description')->nullable();
            $table->string('type', 32);
            $table->decimal('value', 12, 4);
            $table->boolean('active')->default(true);
            $table->unsignedInteger('stacking_priority')->default(0);
            $table->unsignedInteger('max_uses_per_user')->nullable();
            $table->unsignedInteger('max_global_uses')->nullable();
            $table->unsignedInteger('global_usage_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
