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
        Schema::create('app_releases', function (Blueprint $table) {

            $table->id();

            $table->string('name')
                ->default('GenesysMeta App');

            $table->string('version');

            $table->string('platform')
                ->default('android');

            $table->string('file_path')
                ->nullable();

            $table->unsignedBigInteger('file_size')
                ->nullable();

            $table->string('sha256', 64)
                ->nullable();

            $table->longText('notes')
                ->nullable();

            $table->text('requirements')
                ->nullable();

            $table->boolean('is_active')
                ->default(true);

            $table->boolean('is_latest')
                ->default(false);

            $table->date('released_at')
                ->nullable();

            $table->unsignedInteger('download_count')
                ->default(0);

            $table->timestamps();

            $table->index(['platform', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_releases');
    }
};
