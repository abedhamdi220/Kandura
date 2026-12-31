<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('designs', function (Blueprint $table): void {
            $table->string('slug', 140)->nullable()->unique()->after('customer_id');
            $table->string('sku', 80)->nullable()->unique()->after('slug');
            $table->json('title')->nullable()->after('name');
            $table->json('subtitle')->nullable()->after('title');
            $table->json('eyebrow')->nullable()->after('subtitle');
            $table->string('collection', 80)->nullable()->index()->after('eyebrow');
            $table->json('badge')->nullable()->after('collection');
            $table->json('meta_title')->nullable()->after('badge');
            $table->json('meta_description')->nullable()->after('meta_title');
            $table->unsignedInteger('sort_order')->default(0)->after('is_public');
            $table->foreignId('created_by_admin_id')
                ->nullable()
                ->after('sort_order')
                ->constrained('admins')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('designs', function (Blueprint $table): void {
            $table->dropForeign(['created_by_admin_id']);
            $table->dropUnique(['slug']);
            $table->dropUnique(['sku']);
            $table->dropIndex(['collection']);
            $table->dropColumn([
                'slug', 'sku', 'title', 'subtitle', 'eyebrow', 'collection',
                'badge', 'meta_title', 'meta_description', 'sort_order',
                'created_by_admin_id',
            ]);
        });
    }
};
