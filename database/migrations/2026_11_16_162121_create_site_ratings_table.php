<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Star ratings of SolveKit, asked after a visitor has had results from several calculators.
 * No IP address or user agent is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 500)->nullable();
            $table->string('tool_path', 255)->nullable()->comment('Calculator page the visitor was on');
            $table->unsignedSmallInteger('calculators_used')->default(0);
            $table->string('edit_token_hash', 64)->comment('Lets the same visitor add a comment once');
            $table->timestamp('commented_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_ratings');
    }
};
