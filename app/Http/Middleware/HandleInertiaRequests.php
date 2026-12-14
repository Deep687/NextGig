<?php

namespace App\Http\Middleware;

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
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            // Include notifications in partial visits too, even when the message text repeats.
            'unreadNotices' => fn () => $request->user()
                ? \App\Models\ActivityNotice::where('user_id', $request->user()->id)->whereNull('read_at')->count() : 0,
            'flash' => \Inertia\Inertia::always(function () use ($request) {
                $flash = [
                    'status' => $request->session()->get('status'),
                    'success' => $request->session()->get('success'),
                    'error' => $request->session()->get('error'),
                ];
                $flash['id'] = ($flash['status'] || $flash['success'] || $flash['error']) ? (string) str()->uuid() : null;

                return $flash;
            }),
        ];
    }
}
