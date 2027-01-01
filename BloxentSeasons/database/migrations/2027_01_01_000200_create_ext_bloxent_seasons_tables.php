<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ext_bloxent_seasons', function (Blueprint $table): void {
            $table->string('key', 40)->primary();
            $table->longText('value');
        });
        Schema::create('ext_bloxent_seasons_off', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('off');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ext_bloxent_seasons_off');
        Schema::dropIfExists('ext_bloxent_seasons');
    }
};
