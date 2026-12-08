<?php

namespace App\Http\Middleware;

use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        // Always pin guards: admin login must not feed User-only props (books, etc.).
        $user = $this->guardUser($request, 'web');
        $admin = $this->guardUser($request, 'admin');

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user instanceof \App\Models\User ? [
                    ...$user->only(['id', 'name', 'email', 'phone']),
                    'role' => $user->role?->value ?? 'general',
                ] : null,
                'admin' => $admin instanceof \App\Models\Admin ? $admin->only(['id', 'name', 'email']) : null,
            ],
            'currentBook' => fn () => $user instanceof \App\Models\User
                ? app(BookService::class)->current($user)->only(['id', 'name'])
                : null,
            'books' => fn () => $user instanceof \App\Models\User ? Book::orderBy('id')->get(['id', 'name']) : [],
            'unreadCount' => fn () => $user instanceof \App\Models\User ? $user->unreadNotifications()->count() : 0,
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }

    private function guardUser(\Illuminate\Http\Request $request, string $guard): mixed
    {
        try {
            if (! config("auth.guards.{$guard}")) {
                return null;
            }

            return $request->user($guard);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }
}
