<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('photo')->nullable();
            $table->json('settings')->nullable();
        });

        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->index('user_id');
            $table->string('name', 120);
            $table->bigInteger('color');
            $table->smallInteger('icon')->nullable();
            $table->string('category', 80)->nullable();
            $table->text('note')->nullable();
            $table->smallInteger('reminder')->default(480);
            $table->json('days');
            $table->date('created');
            $table->timestamps();
        });

        Schema::create('habit_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('habit_id')->constrained()->cascadeOnDelete();
            $table->date('completed_on');
            $table->unique(['habit_id', 'completed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habit_completions');
        Schema::dropIfExists('habits');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['photo', 'settings']);
        });
    }
};
