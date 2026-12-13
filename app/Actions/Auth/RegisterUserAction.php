<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Models\Employer;
use App\Models\Jobseeker;
use Illuminate\Support\Facades\Hash;
use App\Events\UserRegistered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RegisterUserAction
{
    public function execute(array $data, int $role_id): User
    {
        $data['password'] = Hash::make($data['password']);

        $user = DB::transaction(function () use ($data, $role_id) {
            $user = User::create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role_id' => $role_id,
            ]);

            if ($role_id == 2) {
                Employer::create([
                    'user_id' => $user->id,
                    'name' => $data['name'] ?? $user->full_name,
                    'email' => $user->email,
                    'address' => $data['address'] ?? 'Not Provided',
                    'phone' => $data['phone'] ?? null,
                    'description' => $data['description'] ?? null,
                ]);
            } elseif ($role_id == 3) {
                Jobseeker::create([
                    'user_id' => $user->id,
                    'name' => $data['name'] ?? $user->full_name,
                    'email' => $user->email,
                    'resume' => $data['resume_link'] ?? null,
                ]);
            }

            return $user;
        });

        event(new UserRegistered($user));

        Auth::login($user);

        session()->forget('user_role');

        return $user;
    }
}
