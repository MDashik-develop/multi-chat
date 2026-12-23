<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DemoData;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class TeamController extends Controller
{
    public function index()
    {
        return view('team', ['users' => User::whereNotIn('id', DemoData::staff()->select('id'))->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users',
            'password' => ['required', Password::min(10)],
        ]);

        User::create([...$data, 'is_admin' => $request->boolean('is_admin')]);

        return back()->with('ok', 'নতুন সদস্য যোগ হয়েছে।');
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'is_active' => 'sometimes|boolean',
            'password' => ['sometimes', 'required', Password::min(10)],
        ]);

        if ($user->is($request->user()) && isset($data['is_active'])) {
            throw ValidationException::withMessages(['is_active' => 'নিজের অ্যাকাউন্ট নিজে বন্ধ করা যাবে না।']);
        }

        $user->update($data);

        return back()->with('ok', 'সেভ হয়েছে।');
    }
}
