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
        Schema::table('services', function (Blueprint $table) {
            $table->string('kind')->default('http')->after('name');
            $table->string('server')->nullable()->after('kind');
            $table->string('event')->nullable()->after('server');
            $table->index(['server', 'event']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('url')->nullable()->change();
        });

        Schema::table('checks', function (Blueprint $table) {
            $table->decimal('value', 8, 2)->nullable()->after('ok');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('checks', function (Blueprint $table) {
            $table->dropColumn('value');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('url')->nullable(false)->change();
            $table->dropIndex(['server', 'event']);
            $table->dropColumn(['kind', 'server', 'event']);
        });
    }
};
