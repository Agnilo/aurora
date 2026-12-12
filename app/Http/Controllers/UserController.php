<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

use App\Models\User;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): \Illuminate\Contracts\View\View
    {
        $users = User::all();
        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): \Illuminate\Contracts\View\View
    {
        return view('users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): \Illuminate\Http\RedirectResponse
    {
        /** @var array{name: string, email: string, password: string} $validated Validated by the rules below. */
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email',
            'password' => ['bail', 'required', 'string', new \App\Rules\PasswordBytes, new \App\Rules\PasswordRequirements, 'confirmed'],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        User::create($validated);

        return redirect()->route('users.index', ['locale' => app()->getLocale()])
            ->with('success', t('admin.user_created'));
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id): void
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $locale, User $user): \Illuminate\Contracts\View\View
    {
        return view('users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $locale, User $user): \Illuminate\Http\RedirectResponse
    {
        /** @var array{name: string, email: string, password?: string|null} $validated Validated by the rules below. */
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,' . $user->id,
            'password' => ['bail', 'nullable', 'string', new \App\Rules\PasswordBytes, new \App\Rules\PasswordRequirements, 'confirmed'],
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $user->update($validated);

        return redirect()->route('users.index', ['locale' => app()->getLocale()])
            ->with('success', t('dashboard.user_updated'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $locale, User $user): \Illuminate\Http\RedirectResponse
    {
        app(\App\Services\AccountDeletionService::class)->delete($user);
        return redirect()->route('users.index', ['locale' => app()->getLocale()])
            ->with('success', t('admin.user_deleted'));
    }
}
