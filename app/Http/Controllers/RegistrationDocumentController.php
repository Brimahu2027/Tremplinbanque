<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RegistrationDocumentController extends Controller
{
    public function create(): View
    {
        return view('client.registration-document');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['document' => ['required', 'file', 'mimes:pdf', 'max:10240']]);
        $user = $request->user();
        if ($user->registration_pdf_path) {
            return back()->withErrors(['document' => 'Un document a déjà été soumis.']);
        }

        $path = $request->file('document')->store('registration-documents', 'local');
        if (! $path) {
            return back()->withErrors(['document' => 'Le fichier n’a pas pu être enregistré. Réessayez.']);
        }

        $user->forceFill(['registration_pdf_path' => $path, 'registration_pdf_submitted_at' => now()])->save();

        return redirect()->route('client.registration-document')->with('success', 'Votre document a été transmis.');
    }

    public function index(): View
    {
        $clients = User::query()->where('role', 'client')->whereNotNull('registration_pdf_path')
            ->latest('registration_pdf_submitted_at')->paginate(20);

        return view('admin.registration-documents', compact('clients'));
    }

    public function show(User $user): StreamedResponse
    {
        abort_unless($user->role === 'client' && $user->registration_pdf_path, 404);
        abort_unless(Storage::disk('local')->exists($user->registration_pdf_path), 404);

        return Storage::disk('local')->response($user->registration_pdf_path, 'document.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
