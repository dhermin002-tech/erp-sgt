<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

// SEC-R10-001 (contrôle T400, R7 retenu par le manager) — confirmation du mot de passe, mécanisme standard
// de Laravel (clé de session auth.password_confirmed_at, route nommée password.confirm).
class ConfirmationMotDePasseController extends Controller
{
    public function show(): View
    {
        return view('auth.confirmer-mot-de-passe');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['password' => 'required|string'], ['password.required' => 'Le mot de passe est obligatoire.']);

        if (! Hash::check($request->password, $request->user()->password)) {
            Log::warning('confirmation-mdp-echec', ['user_id' => $request->user()->id, 'ip' => $request->ip()]);

            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }

        $request->session()->passwordConfirmed();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Mot de passe confirmé : vous pouvez reprendre l’action sur la tâche provisoire.');
    }
}
