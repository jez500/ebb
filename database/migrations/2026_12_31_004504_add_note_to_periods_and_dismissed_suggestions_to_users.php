<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('periods', function (Blueprint $table) {
            $table->text('note')->nullable()->after('ends_on');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('dismissed_suggestions')->nullable()->after('show_fertile');
        });
    }

    public function down(): void
    {
        Schema::table('periods', function (Blueprint $table) {
            $table->dropColumn('note');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('dismissed_suggestions');
        });
    }
};
