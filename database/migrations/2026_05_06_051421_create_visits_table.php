<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->ipAddress('ip')->index();
            $table->string('city', 128)->nullable();
            $table->string('country', 64)->nullable();
            $table->string('device', 64)->nullable();
            $table->string('browser', 64)->nullable();
            $table->string('os', 64)->nullable();
            $table->text('page_url');
            $table->text('referrer')->nullable();
            $table->string('language', 16)->nullable();
            $table->string('screen', 32)->nullable();
            $table->timestamp('visited_at')->index();
            $table->timestamps();

            $table->index(['ip', 'visited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
