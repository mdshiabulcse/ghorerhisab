<?php

namespace App\Http\Controllers;

use App\Enums\Direction;
use App\Enums\TransactionType;
use App\Http\Requests\TransactionRequest;
use App\Models\Transaction;
use App\Models\User;
use App\Services\BookService;
use App\Services\EntryOptionsService;
use App\Services\TransactionService;
use App\Services\TransferService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransactionController extends Controller
{
    public function __construct(
        private readonly TransactionService $transactions,
        private readonly TransferService $transfers,
        private readonly EntryOptionsService $options,
        private readonly BookService $books,
    ) {
    }

    public function create(Request $request): Response
    {
        $mode = in_array($request->query('mode'), ['in', 'out', 'transfer'], true) ? $request->query('mode') : 'out';
        $book = $this->books->current($request->user());

        return Inertia::render('Entry/Create', [
            'mode' => $mode,
            'account' => $request->integer('account') ?: null,
            'transaction' => null,
            'now' => now()->format('Y-m-d\TH:i'),
            ...$this->options->forUser($request->user(), $book),
        ]);
    }

    public function store(TransactionRequest $request): RedirectResponse
    {
        $data = $this->withAttachment($request, $request->user());
        $txn = $this->save($request->user(), $data);

        $mode = $txn->direction === Direction::In ? 'in' : ($txn->to_account_id ? 'transfer' : 'out');

        return $request->boolean('another')
            ? to_route('transactions.create', ['mode' => $mode])->with('success', 'সেভ হয়েছে। আরেকটা লিখুন।')
            : to_route('home')->with('success', 'সেভ হয়েছে।');
    }

    public function edit(Request $request, Transaction $transaction): Response
    {
        Gate::authorize('view', $transaction);

        $transaction->loadMissing('contact');
        $book = $this->books->current($request->user());

        return Inertia::render('Entry/Create', [
            'mode' => $transaction->direction === Direction::In ? 'in' : ($transaction->to_account_id ? 'transfer' : 'out'),
            'transaction' => [
                'id' => $transaction->id,
                'ref_no' => $transaction->ref_no,
                'type' => $transaction->type->value,
                'amount' => (string) $transaction->amount,
                'account_id' => $transaction->account_id,
                'to_account_id' => $transaction->to_account_id,
                'contact_id' => $transaction->contact_id,
                'category_id' => $transaction->category_id,
                'purpose_id' => $transaction->purpose_id,
                'txn_at' => $transaction->txn_at->format('Y-m-d\TH:i'),
                'note' => $transaction->note,
                'has_attachment' => $transaction->attachment !== null,
            ],
            'now' => now()->format('Y-m-d\TH:i'),
            ...$this->options->forUser($request->user(), $transaction->book_id === $book->id ? $book : $transaction->book),
        ]);
    }

    public function update(TransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $data = $this->withAttachment($request, $request->user());
        $old = $transaction->attachment;

        $txn = $this->transactions->update($transaction, $data);

        if (isset($data['attachment']) && $old && $old !== $txn->attachment) {
            Storage::disk('local')->delete($old);
        }

        return to_route('statement.index')->with('success', 'এন্ট্রি আপডেট হয়েছে।');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        Gate::authorize('delete', $transaction);

        $this->transactions->delete($transaction);

        return to_route('statement.index')->with('success', 'এন্ট্রি মুছে ফেলা হয়েছে।');
    }

    public function attachment(Transaction $transaction): StreamedResponse
    {
        Gate::authorize('view', $transaction);
        abort_unless($transaction->attachment && Storage::disk('local')->exists($transaction->attachment), 404);

        return Storage::disk('local')->response($transaction->attachment);
    }

    private function save(User $user, array $data): Transaction
    {
        $type = TransactionType::from($data['type']);

        return match (true) {
            $type->direction() === Direction::In => $this->transactions->cashIn($user, $data),
            ! empty($data['to_account_id']) || $type === TransactionType::CardPayment => $this->transfers->toAccount($user, $data),
            $type === TransactionType::Transfer => $this->transfers->toContact($user, $data),
            default => $this->transactions->cashOut($user, $data),
        };
    }

    /** Receipts are private: stored on the local disk and served only through the attachment route. */
    private function withAttachment(TransactionRequest $request, User $user): array
    {
        $data = $request->safe()->except(['attachment', 'another']);
        $file = $request->file('attachment');

        if ($file instanceof UploadedFile) {
            $data['attachment'] = $file->store("attachments/{$user->id}", 'local');
        }

        return $data;
    }
}
