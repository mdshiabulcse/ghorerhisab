<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('title', 100);
            $table->string('institution', 100)->nullable();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            // Loan amount; for DPS the planned maturity amount.
            $table->decimal('principal', 14, 2);
            $table->decimal('interest_rate', 5, 2)->nullable();
            $table->decimal('installment_amount', 14, 2)->nullable();
            $table->unsignedSmallInteger('installments_total')->nullable();
            // First installment date for scheduled loans, otherwise the date the money changed hands.
            $table->date('start_date');
            $table->date('due_date')->nullable();
            // Installments / repayments made before the loan was added to the app.
            $table->unsignedSmallInteger('opening_paid_count')->default(0);
            $table->decimal('opening_paid_amount', 14, 2)->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'book_id', 'kind']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('loan_id')->nullable()->after('purpose_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loan_id');
        });

        Schema::dropIfExists('loans');
    }
};
