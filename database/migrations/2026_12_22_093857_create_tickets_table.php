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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('customer_email');
            $table->string('subject');
            $table->text('body');

            $table->string('status')->default('pending')->index();
            $table->string('category')->nullable()->index();
            $table->string('priority')->nullable()->index();
            $table->string('sentiment')->nullable();

            $table->unsignedTinyInteger('ai_confidence')->nullable(); // 0–100
            $table->string('ai_summary')->nullable();
            $table->string('assigned_team')->nullable();
            $table->text('error')->nullable();

            $table->boolean('manually_corrected')->default(false);
            $table->timestamp('classified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
