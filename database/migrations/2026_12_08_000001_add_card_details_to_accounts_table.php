<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->string('card_issuer', 100)->nullable()->after('credit_limit');
            // Only the last four digits are ever stored.
            $table->char('card_last4', 4)->nullable()->after('card_issuer');
            $table->unsignedTinyInteger('statement_day')->nullable()->after('card_last4');
            $table->unsignedTinyInteger('due_day')->nullable()->after('statement_day');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn(['card_issuer', 'card_last4', 'statement_day', 'due_day']);
        });
    }
};
