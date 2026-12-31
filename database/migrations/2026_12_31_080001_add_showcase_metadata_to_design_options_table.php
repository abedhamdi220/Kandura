<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('design_options', function (Blueprint $table): void {
            $table->string('slug', 120)->nullable()->unique()->after('type');
            $table->json('title')->nullable()->after('name');
            $table->json('subtitle')->nullable()->after('title');
            $table->json('description')->nullable()->after('subtitle');
            $table->json('value')->nullable()->after('description');
            $table->boolean('is_featured')->default(false)->after('is_active');
            $table->unsignedInteger('sort_order')->default(0)->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('design_options', function (Blueprint $table): void {
            $table->dropUnique(['slug']);
            $table->dropColumn([
                'slug', 'title', 'subtitle', 'description', 'value',
                'is_featured', 'sort_order',
            ]);
        });
    }
};
