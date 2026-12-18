<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('administrators', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('owner')->default(false);
            $table->json('preferences')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('admin_resets', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('activity_log', function (Blueprint $table) {
            $table->id();
            $table->string('level');
            $table->string('event');
            $table->string('message', 500);
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->index();
        });
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('administrator_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('format');
            $table->string('period');
            $table->json('summary');
            $table->timestamp('created_at');
        });
        Schema::table('habits', function (Blueprint $table) {
            $table->boolean('active')->default(true);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('habits', function (Blueprint $table) {
            $table->dropColumn('active');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('active');
        });
        foreach (['reports', 'activity_log', 'admin_resets', 'administrators'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
