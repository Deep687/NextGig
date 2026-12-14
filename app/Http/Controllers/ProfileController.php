<?php

namespace App\Http\Controllers;

use App\Actions\Profile\UpdateProfileAction;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use App\Services\PrivateUploads;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function __construct(private ProfileService $profileService)
    {
    }

    public function profile()
    {
        $user = $this->profileService->getProfileData();

        if (! $user) {
            return redirect()->route('login');
        }

        return Inertia::render('Profile', [
            'user' => $user,
            'company' => $user->role?->name === 'Employer' ? $user->employer?->only('id', 'name', 'description') : null,
        ]);
    }

    public function update(ProfileUpdateRequest $request, UpdateProfileAction $action)
    {
        $action->execute(
            $request->user(),
            $request->validated('full_name'),
            $request->file('photo'),
            $request->boolean('remove_photo'),
        );

        if ($request->user()->role?->name === 'Employer' && $request->has('company_description')) {
            $request->user()->employer?->update(['description' => $request->validated('company_description')]);
        }

        return back()->with('status', 'Profile saved.');
    }

    /**
     * Serve a user's profile photo from the private uploads disk. Signed-in users only;
     * the URL carries a version so it can be cached.
     */
    public function photo(User $user)
    {
        return response(PrivateUploads::download($user->photo_path), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=604800, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
