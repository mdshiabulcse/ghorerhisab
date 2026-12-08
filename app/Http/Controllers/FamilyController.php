<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyInviteRequest;
use App\Http\Requests\FamilyRespondRequest;
use App\Models\Connection;
use App\Models\RelationType;
use App\Services\ConnectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FamilyController extends Controller
{
    public function __construct(private readonly ConnectionService $connections)
    {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Family/Index', [
            'connections' => $this->connections->listFor($request->user()),
            'relationTypes' => $this->relationOptions($request->user()->id),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Family/Invite', [
            'relationTypes' => $this->relationOptions(request()->user()->id),
        ]);
    }

    public function store(FamilyInviteRequest $request): RedirectResponse
    {
        $this->connections->invite($request->user(), $request->validated());

        return to_route('family.index')->with('success', 'পরিবার/বন্ধু রিকোয়েস্ট পাঠানো হয়েছে।');
    }

    public function accept(FamilyRespondRequest $request, Connection $connection): RedirectResponse
    {
        Gate::authorize('update', $connection);
        $this->connections->accept($connection, $request->user(), (int) $request->validated('relation_type_id'));

        return back()->with('success', 'রিকোয়েস্ট গ্রহণ করা হয়েছে।');
    }

    public function decline(Connection $connection): RedirectResponse
    {
        Gate::authorize('update', $connection);
        $this->connections->decline($connection, request()->user());

        return back()->with('success', 'রিকোয়েস্ট বাতিল করা হয়েছে।');
    }

    public function destroy(Connection $connection): RedirectResponse
    {
        Gate::authorize('delete', $connection);
        $this->connections->cancel($connection, request()->user());

        return back()->with('success', 'রিকোয়েস্ট তুলে নেওয়া হয়েছে।');
    }

    /** @return list<array{value: int, label: string}> */
    private function relationOptions(int $userId): array
    {
        return RelationType::ownedBy(request()->user())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (RelationType $r) => ['value' => $r->id, 'label' => $r->name])
            ->all();
    }
}
