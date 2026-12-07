<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_key', 40);
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(true);
            $table->decimal('threshold_amount', 14, 2)->nullable();
            $table->unsignedSmallInteger('remind_days_before')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'event_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_settings');
    }
};
