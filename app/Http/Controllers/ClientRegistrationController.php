<?php

namespace App\Http\Controllers;

use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ClientRegistrationController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return Auth::user()->role === 'admin'
                ? redirect()->route('admin.dashboard')
                : redirect()->route('client.dashboard');
        }

        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'birth_date' => ['required', 'date', 'before:today'],
            'birth_place' => ['required', 'string', 'max:160'],
            'profession' => ['nullable', 'string', 'max:160'],
            'estimated_monthly_income' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'string', 'min:10'],
            'terms' => ['accepted'],
        ], [
            'terms.accepted' => 'Veuillez confirmer avoir lu les informations avant de continuer.',
        ]);

        // Aucun compte n'est créé ici : les informations restent en session jusqu'à la validation du code.
        $request->session()->put('pending_registration', [
            'first_name' => trim($validated['first_name']),
            'last_name' => trim($validated['last_name']),
            'birth_date' => $validated['birth_date'],
            'birth_place' => trim($validated['birth_place']),
            'profession' => isset($validated['profession']) ? trim($validated['profession']) : null,
            'estimated_monthly_income' => $validated['estimated_monthly_income'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'client',
            'status' => 'pending',
        ]);

        $code = (string) random_int(100000, 999999);
        EmailCode::query()->create([
            'email' => $validated['email'],
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
            'sent_at' => now(),
        ]);

        $delivery = $this->deliverCode($validated['email'], $code);

        return redirect()->route('verification.notice')->with($delivery['key'], $delivery['message']);
    }

    public function notice(): View|RedirectResponse
    {
        if (auth()->user()?->email_verified_at && auth()->user()->role === 'client') {
            return redirect()->route('client.dashboard');
        }

        $email = $this->emailToVerify();

        return $email
            ? view('auth.verify-email', ['email' => $email])
            : redirect()->route('register');
    }

    public function verify(Request $request): RedirectResponse
    {
        $email = $this->emailToVerify();
        if (! $email) {
            return redirect()->route('register');
        }

        $validated = $request->validate(['code' => ['required', 'digits:6']]);
        $record = EmailCode::query()
            ->where('email', $email)
            ->whereNull('consumed_at')
            ->latest('created_at')
            ->first();

        if (! $record || $record->expires_at->isPast() || $record->attempts >= 5) {
            return back()->withErrors(['code' => 'Ce code a expiré ou n’est plus utilisable. Demandez un nouveau code.']);
        }

        if (! Hash::check($validated['code'], $record->code_hash)) {
            $record->increment('attempts');

            return back()->withErrors(['code' => 'Le code saisi est incorrect.']);
        }

        $record->update(['consumed_at' => now()]);
        if (auth()->check()) {
            auth()->user()->forceFill(['email_verified_at' => now()])->save();
        } else {
            // Le code est bon : le compte est créé maintenant.
            $pending = $request->session()->pull('pending_registration');

            if (User::query()->where('email', $email)->exists()) {
                return redirect()->route('login');
            }

            $user = User::query()->create($pending + ['email_verified_at' => now()]);
            Auth::login($user);
            $request->session()->regenerate();
        }

        return redirect()->route('client.dashboard')->with('success', 'Votre adresse e-mail est vérifiée.');
    }

    public function resend(): RedirectResponse
    {
        $email = $this->emailToVerify();
        if (! $email) {
            return redirect()->route('register');
        }

        $latest = EmailCode::query()->where('email', $email)->latest('created_at')->first();
        if ($latest && $latest->sent_at->gt(now()->subMinute())) {
            return back()->withErrors(['code' => 'Attendez une minute avant de demander un nouveau code.']);
        }

        EmailCode::query()->where('email', $email)->whereNull('consumed_at')->update(['consumed_at' => now()]);
        $code = (string) random_int(100000, 999999);
        EmailCode::query()->create([
            'email' => $email,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
            'sent_at' => now(),
        ]);
        $delivery = $this->deliverCode($email, $code);

        return back()->with($delivery['key'], $delivery['message']);
    }

    // Compte existant non vérifié, ou inscription en attente dans la session.
    private function emailToVerify(): ?string
    {
        if ($user = auth()->user()) {
            abort_unless($user->role === 'client', 403);

            return $user->email;
        }

        return session('pending_registration.email');
    }

    private function deliverCode(string $email, string $code): array
    {
        try {
            Mail::send(['html' => 'emails.verification-code', 'text' => 'emails.verification-code-text'], ['code' => $code], function ($message) use ($email): void {
                $message->to($email)->subject('Vérification de votre adresse e-mail');
            });
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return ['key' => 'delivery_error', 'message' => 'L’envoi du code a échoué. Réessayez dans une minute.'];
        }

        if (config('mail.default') === 'log') {
            return ['key' => 'status', 'message' => 'Mode local : le code est enregistré dans le journal Laravel. Aucun e-mail n’a été envoyé.'];
        }

        return ['key' => 'status', 'message' => 'Le code a été transmis au service de messagerie.'];
    }
}
