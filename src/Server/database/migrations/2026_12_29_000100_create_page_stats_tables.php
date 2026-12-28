<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Daily totals of page views, visitors and link clicks (App\Site\Stats). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_stats', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('kind', 10);
            $table->string('path', 255);
            $table->string('source', 12);
            $table->uuid('item_id')->nullable();
            $table->unsignedInteger('count')->default(0);

            $table->unique(['day', 'kind', 'path', 'source']);
            $table->index(['item_id', 'day']);
        });

        Schema::create('stat_visitors', function (Blueprint $table) {
            $table->date('day');
            $table->char('code', 64);

            $table->primary(['day', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stat_visitors');
        Schema::dropIfExists('page_stats');
    }
};
