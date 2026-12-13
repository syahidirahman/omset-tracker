<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Register a new internal user account.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        User::create($request->safe()->only(['name', 'email', 'password']));

        $range = OmsetController::resolveRange($request->input('range'));

        return redirect()
            ->route('omset.index', ['range' => $range])
            ->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    /**
     * Delete an existing user account other than the current user.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        $range = OmsetController::resolveRange($request->input('range'));

        if ($request->user()->is($user)) {
            return redirect()
                ->route('omset.index', ['range' => $range])
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()
            ->route('omset.index', ['range' => $range])
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
