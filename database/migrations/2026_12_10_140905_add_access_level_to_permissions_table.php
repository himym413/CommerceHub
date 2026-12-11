<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('permissions', function (Blueprint $table) {
            $table->unsignedTinyInteger('access_level')->default(0)->after('description');
            $table->dropUnique('permissions_name_unique');
            $table->unique(['name', 'access_level']);
        });

        DB::table('permissions')
            ->update(['access_level' => 2]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $hasDuplicates = DB::table('permissions')
            ->select('name')
            ->groupBy('name')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicates) {
            throw new RuntimeException('Permission variants must be resolved before rollback.');
        }

        $hasRestrictedPermissions = DB::table('permissions')
            ->where('access_level', '!=', 2)
            ->exists();

        if ($hasRestrictedPermissions) {
            throw new RuntimeException('Rollback would remove access restrictions. All permissions must have access level 2 before rollback.');
        }

        Schema::table('permissions', function (Blueprint $table) {
            $table->dropUnique(['name', 'access_level']);
            $table->unique('name');
            $table->dropColumn('access_level');
        });
    }
};
