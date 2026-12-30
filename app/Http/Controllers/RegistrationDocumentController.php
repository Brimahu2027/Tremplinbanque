<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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
        $user = $request->user();
        if ($user->registration_pdf_path && $user->selfie_path) {
            return back()->withErrors(['document' => 'Vos documents ont déjà été soumis.']);
        }

        // On ne demande que les pièces encore manquantes.
        $rules = [];
        if (! $user->registration_pdf_path) {
            $rules['document'] = ['required', 'file', 'mimes:pdf', 'max:10240'];
        }
        if (! $user->selfie_path) {
            $rules['selfie'] = ['required', 'file', 'mimes:jpg,jpeg,png', 'max:5120'];
        }
        $request->validate($rules, [
            'document.required' => 'Ajoutez le PDF de votre carte.',
            'selfie.required' => 'Prenez votre photo selfie avant de transmettre.',
        ]);

        $data = [];
        foreach (['document' => ['registration_pdf_path', 'registration_pdf_submitted_at', 'registration-documents'], 'selfie' => ['selfie_path', 'selfie_submitted_at', 'selfies']] as $field => [$column, $date, $folder]) {
            if (! isset($rules[$field])) {
                continue;
            }
            $path = $request->file($field)->store($folder, 'local');
            if (! $path) {
                return back()->withErrors([$field => 'Le fichier n’a pas pu être enregistré. Réessayez.']);
            }
            $data[$column] = $path;
            $data[$date] = now();
        }

        // Nouvel envoi (ou renvoi après un rejet) : le dossier repasse en attente.
        if ($user->status === 'rejected') {
            $data += ['status' => 'pending', 'status_reason' => null];
        }

        $user->forceFill($data)->save();

        return redirect()->route('client.registration-document')->with('success', 'Vos documents ont été transmis.');
    }

    public function selfie(User $user): StreamedResponse
    {
        abort_unless($user->role === 'client' && $user->selfie_path, 404);
        abort_unless(Storage::disk('local')->exists($user->selfie_path), 404);

        return Storage::disk('local')->response($user->selfie_path, null, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function activate(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'client', 404);

        if (! User::query()->awaitingReview()->whereKey($user->id)->exists()) {
            return back()->withErrors(['activation' => 'Ce dossier est incomplet ou a déjà été traité.']);
        }

        $user->forceFill(['status' => 'approved', 'status_reason' => null, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()])->save();

        return $this->backWithMailResult($user, 'Le compte de '.$user->first_name.' '.$user->last_name.' est activé.');
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'client', 404);
        $reason = $request->validate(
            ['reason' => ['required', 'string', 'max:1000']],
            ['reason.required' => 'Indiquez le motif du rejet.']
        )['reason'];

        if (! User::query()->awaitingReview()->whereKey($user->id)->exists()) {
            return back()->withErrors(['activation' => 'Ce dossier est incomplet ou a déjà été traité.']);
        }

        $files = [$user->registration_pdf_path, $user->selfie_path];

        $user->forceFill([
            'status' => 'rejected', 'status_reason' => $reason,
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            'registration_pdf_path' => null, 'registration_pdf_submitted_at' => null,
            'selfie_path' => null, 'selfie_submitted_at' => null,
        ])->save();

        Storage::disk('local')->delete($files);

        return $this->backWithMailResult($user, 'La demande de '.$user->first_name.' '.$user->last_name.' est rejetée.');
    }

    // Interrogé régulièrement par le tableau de bord admin.
    public function notifications(): JsonResponse
    {
        $pending = User::query()->awaitingReview();

        return response()->json([
            'count' => (clone $pending)->count(),
            'latest' => (string) $pending->max('selfie_submitted_at'),
        ]);
    }

    public function status(Request $request): JsonResponse
    {
        return response()->json(['status' => $request->user()->status]);
    }

    private function backWithMailResult(User $user, string $message): RedirectResponse
    {
        try {
            Mail::send(['html' => 'emails.account-review', 'text' => 'emails.account-review-text'], ['user' => $user], function ($mail) use ($user): void {
                $mail->to($user->email)->subject($user->status === 'approved' ? 'Votre compte est activé' : 'Vos documents sont à soumettre à nouveau');
            });
        } catch (\Throwable $exception) {
            report($exception);

            return back()->with('success', $message.' Attention : l’e-mail au client n’a pas pu être envoyé.');
        }

        return back()->with('success', $message.' Le client a été informé par e-mail.');
    }

    public function index(): View
    {
        $clients = User::query()->where('role', 'client')->whereNotNull('registration_pdf_path')
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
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
