<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Support PINs (QuackHost\Livery\SupportPin): an account's PIN in use and the few before it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('livery_support_pins', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->text('pin');
            $table->unsignedTinyInteger('misses')->default(0);
            $table->timestamp('created_at');
            $table->timestamp('ended_at')->nullable();
            $table->string('ended_by', 8)->nullable();
            $table->unsignedInteger('checked_by')->nullable();

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('checked_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['user_id', 'ended_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('livery_support_pins');
    }
};
