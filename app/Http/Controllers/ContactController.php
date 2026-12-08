<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Contact;
use App\Models\RelationType;
use App\Services\ContactService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function __construct(private readonly ContactService $contacts)
    {
    }

    public function index(Request $request): Response
    {
        $year = (int) now()->year;

        return Inertia::render('Contacts/Index', [
            'year' => $year,
            'selected' => $request->integer('selected') ?: null,
            'contacts' => $this->contacts->summaries($request->user(), $year),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Contacts/Form', [
            'contact' => null,
            'relationTypes' => $this->relationTypes(),
            'linkableUsers' => $this->contacts->linkableUsers(request()->user()),
        ]);
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        $contact = $this->contacts->create($request->user(), $request->validated());

        return to_route('contacts.index', ['selected' => $contact->id])->with('success', 'নতুন মানুষ যোগ হয়েছে।');
    }

    public function edit(Contact $contact): Response
    {
        Gate::authorize('update', $contact);

        $contact->load('linkedUser');

        return Inertia::render('Contacts/Form', [
            'contact' => [
                ...$contact->only(['id', 'name', 'relation_type_id', 'phone', 'note', 'linked_user_id']),
                'linked_user_name' => $contact->linkedUser?->name,
                'linked_user_phone' => $contact->linkedUser?->phone,
            ],
            'relationTypes' => $this->relationTypes(),
            'linkableUsers' => $this->contacts->linkableUsers(request()->user()),
        ]);
    }

    public function update(ContactRequest $request, Contact $contact): RedirectResponse
    {
        $this->contacts->update($contact, $request->validated());

        return to_route('contacts.index', ['selected' => $contact->id])->with('success', 'তথ্য আপডেট হয়েছে।');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        Gate::authorize('delete', $contact);

        $this->contacts->delete($contact);

        return to_route('contacts.index')->with('success', 'মুছে ফেলা হয়েছে।');
    }

    private function relationTypes(): array
    {
        return RelationType::orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (RelationType $r) => ['value' => $r->id, 'label' => $r->name])->all();
    }
}
