<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'must_change_password')) {
                $table->boolean('must_change_password')->default(false)->after('password');
            }
            if (! Schema::hasColumn('users', 'legacy_source')) {
                $table->string('legacy_source', 30)->nullable()->after('module_permissions');
            }
            if (! Schema::hasColumn('users', 'legacy_username')) {
                $table->string('legacy_username', 50)->nullable()->after('legacy_source');
            }
            if (! Schema::hasColumn('users', 'legacy_department')) {
                $table->string('legacy_department', 60)->nullable()->after('legacy_username');
            }
            if (! Schema::hasColumn('users', 'legacy_imported_at')) {
                $table->timestamp('legacy_imported_at')->nullable()->after('legacy_department');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $table->unique(['legacy_source', 'legacy_username'], 'users_legacy_unique');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_legacy_unique');
            $table->dropColumn(['must_change_password', 'legacy_source', 'legacy_username', 'legacy_department', 'legacy_imported_at']);
        });
    }
};
