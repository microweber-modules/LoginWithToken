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
        if (Schema::hasTable('users_temp_login_tokens')) {
            return;
        }

        Schema::create('users_temp_login_tokens', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable();
            $table->text('token')->nullable();
            $table->string('server_ip')->nullable();
            $table->string('login_ip')->nullable();
            $table->dateTime('login_at')->nullable();
            $table->timestamps();
        });

        try {
            Schema::table('users_temp_login_tokens', function (Blueprint $table) {
                $table->index(['user_id']);
                $table->index(['token']);
            });
        } catch (\Exception $e) {
            // Handle the exception if needed
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users_temp_login_tokens');
    }
};
