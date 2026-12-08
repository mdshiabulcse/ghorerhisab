<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurposeRequest;
use App\Models\Purpose;
use App\Services\PurposeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PurposeController extends Controller
{
    public function __construct(private readonly PurposeService $purposes)
    {
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Settings/Purposes', [
            'items' => $this->purposes->list($request->user()),
        ]);
    }

    public function store(PurposeRequest $request): RedirectResponse
    {
        $this->purposes->create($request->user(), $request->validated('name'));

        return back()->with('success', 'নতুন কারণ যোগ হয়েছে।');
    }

    public function update(PurposeRequest $request, Purpose $purpose): RedirectResponse
    {
        Gate::authorize('update', $purpose);
        $this->purposes->update($purpose, $request->validated('name'));

        return back()->with('success', 'কারণ আপডেট হয়েছে।');
    }

    public function destroy(Purpose $purpose): RedirectResponse
    {
        Gate::authorize('delete', $purpose);
        $this->purposes->delete($purpose);

        return back()->with('success', 'কারণ মুছে ফেলা হয়েছে।');
    }
}
