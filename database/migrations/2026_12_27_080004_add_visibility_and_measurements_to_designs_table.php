<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designs', function (Blueprint $table) {
            $table->dropForeign(['size_id']);
            $table->unsignedBigInteger('size_id')->nullable()->change();
            $table->foreign('size_id')->references('id')->on('sizes');
            $table->boolean('is_public')->default(false);
            $table->json('measurements')->nullable();
            $table->index(['is_active', 'is_public'], 'designs_public_visibility_index');
        });

        // Preserve the previous visibility contract: active designs were
        // already visible in the community catalogue before this column existed.
        DB::table('designs')->where('is_active', true)->update(['is_public' => true]);

    }

    public function down(): void
    {
        if (DB::table('designs')->whereNull('size_id')->exists()) {
            throw new \RuntimeException(
                'Cannot roll back custom measurements while designs with a null size_id exist.'
            );
        }

        Schema::table('designs', function (Blueprint $table) {
            $table->dropIndex('designs_public_visibility_index');
            $table->dropForeign(['size_id']);
            $table->unsignedBigInteger('size_id')->nullable(false)->change();
            $table->foreign('size_id')->references('id')->on('sizes');
            $table->dropColumn(['is_public', 'measurements']);
        });
    }
};
