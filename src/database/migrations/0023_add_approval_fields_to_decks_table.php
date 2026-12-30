<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('decks', function (Blueprint $table) {
            $table->string('approval_status')
                ->default('private')
                ->after('is_active')
                ->index();

            $table->timestamp('submitted_at')
                ->nullable()
                ->after('approval_status');

            $table->timestamp('reviewed_at')
                ->nullable()
                ->after('submitted_at');
        });

        DB::table('decks')
            ->whereNull('user_id')
            ->update(['approval_status' => 'approved']);

        DB::table('decks')
            ->whereNotNull('user_id')
            ->update(['approval_status' => 'private']);

    }

    public function down(): void
    {
        Schema::table('decks', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropColumn([
                'approval_status',
                'submitted_at',
                'reviewed_at',
            ]);
        });

    }
};
