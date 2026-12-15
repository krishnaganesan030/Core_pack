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
        if (Schema::hasTable('content_sections')) {
            Schema::table('content_sections', function (Blueprint $table) {
                $table->index(['page_key', 'is_active', 'sort_order'], 'content_sections_lookup_idx');
            });
        }

        if (Schema::hasTable('banners')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->index(['is_active', 'sort_order'], 'banners_active_sort_idx');
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->index(['product_id', 'status', 'created_at'], 'reviews_product_status_created_idx');
            });
        }

        if (Schema::hasTable('blogs')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->index(['status', 'published_at'], 'blogs_status_published_idx');
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->index(['parent_id', 'is_active', 'sort_order'], 'categories_parent_active_sort_idx');
            });
        }

        if (Schema::hasTable('faqs')) {
            Schema::table('faqs', function (Blueprint $table) {
                $table->index(['is_published', 'category', 'sort_order'], 'faqs_published_cat_sort_idx');
            });
        }

        if (Schema::hasTable('addresses')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->index(['user_id', 'is_default'], 'addresses_user_default_idx');
            });
        }

        if (Schema::hasTable('cms_pages')) {
            Schema::table('cms_pages', function (Blueprint $table) {
                $table->index(['status', 'is_active', 'page_type'], 'cms_pages_lookup_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cms_pages')) {
            Schema::table('cms_pages', function (Blueprint $table) {
                $table->dropIndex('cms_pages_lookup_idx');
            });
        }

        if (Schema::hasTable('addresses')) {
            Schema::table('addresses', function (Blueprint $table) {
                $table->dropIndex('addresses_user_default_idx');
            });
        }

        if (Schema::hasTable('faqs')) {
            Schema::table('faqs', function (Blueprint $table) {
                $table->dropIndex('faqs_published_cat_sort_idx');
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropIndex('categories_parent_active_sort_idx');
            });
        }

        if (Schema::hasTable('blogs')) {
            Schema::table('blogs', function (Blueprint $table) {
                $table->dropIndex('blogs_status_published_idx');
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropIndex('reviews_product_status_created_idx');
            });
        }

        if (Schema::hasTable('banners')) {
            Schema::table('banners', function (Blueprint $table) {
                $table->dropIndex('banners_active_sort_idx');
            });
        }

        if (Schema::hasTable('content_sections')) {
            Schema::table('content_sections', function (Blueprint $table) {
                $table->dropIndex('content_sections_lookup_idx');
            });
        }
    }
};
