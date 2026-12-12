<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PinoyCentral's roles. A site admin runs states, cities and the review queue. An item manager
 * runs one state, city, business or organisation (its articles and blogs too), as LocalHubs'
 * CanManage grants did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::create('item_managers', function (Blueprint $table) {
            $table->id();
            $table->uuid('item_id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['item_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_managers');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_admin'));
    }
};
