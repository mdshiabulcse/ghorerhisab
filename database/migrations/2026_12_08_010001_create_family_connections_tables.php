<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('addressee_id')->constrained('users')->cascadeOnDelete();
            // Sorted pair so only one row exists between two users.
            $table->unsignedBigInteger('user_low_id');
            $table->unsignedBigInteger('user_high_id');
            $table->foreignId('requester_relation_id')->constrained('relation_types')->restrictOnDelete();
            $table->foreignId('addressee_relation_id')->nullable()->constrained('relation_types')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->unique(['user_low_id', 'user_high_id']);
            $table->index(['addressee_id', 'status']);
            $table->index(['requester_id', 'status']);
        });

        Schema::table('contacts', function (Blueprint $table) {
            $table->foreignId('linked_user_id')->nullable()->after('note')->constrained('users')->nullOnDelete();
            $table->foreignId('connection_id')->nullable()->after('linked_user_id')->constrained('connections')->nullOnDelete();
            $table->unique(['user_id', 'linked_user_id']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // direct | group
            $table->string('name', 100)->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('conversation_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('member'); // owner | member
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->timestamp('muted_until')->nullable();
            $table->timestamps();

            $table->unique(['conversation_id', 'user_id']);
            $table->index(['user_id', 'conversation_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('text'); // text | image | transfer | system
            $table->text('body')->nullable(); // encrypted cast on the model
            $table->string('attachment_path')->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['conversation_id', 'id']);
        });

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->foreign('last_read_message_id')->references('id')->on('messages')->nullOnDelete();
        });

        Schema::create('shared_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('status', 20)->default('pending'); // pending | accepted | ignored
            $table->timestamps();

            $table->unique('transaction_id');
            $table->index(['receiver_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shared_transfers');

        Schema::table('conversation_user', function (Blueprint $table) {
            $table->dropForeign(['last_read_message_id']);
        });

        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversation_user');
        Schema::dropIfExists('conversations');

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'linked_user_id']);
            $table->dropConstrainedForeignId('connection_id');
            $table->dropConstrainedForeignId('linked_user_id');
        });

        Schema::dropIfExists('connections');
    }
};
