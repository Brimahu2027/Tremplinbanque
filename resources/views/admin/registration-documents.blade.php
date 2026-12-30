@extends('layouts.dashboard')

@section('title', 'Documents d’inscription')

@section('content')
  <div class="dashboard-page-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span> ADMINISTRATION</p><h1>Documents d’inscription</h1><p>Consultez les documents transmis et activez les comptes.</p></div></div>
  @if(session('success'))<p class="dashboard-flash" role="status">{{ session('success') }}</p>@endif
  @error('activation')<p class="dashboard-alert" role="alert">{{ $message }}</p>@enderror
  @error('reason')<p class="dashboard-alert" role="alert">{{ $message }}</p>@enderror
  @forelse($clients as $client)
    <div class="request-list-card" style="flex-wrap:wrap">
      <span class="request-list-icon"><x-icon name="file" /></span>
      <span class="request-list-main"><strong>{{ $client->first_name }} {{ $client->last_name }}</strong><small>{{ $client->email }} · {{ $client->registration_pdf_submitted_at?->format('d/m/Y H:i') }}</small></span>
      <a class="dashboard-text-link" href="{{ route('admin.registration-document.show', $client) }}" target="_blank" rel="noopener">Ouvrir le PDF <x-icon name="arrow-up-right" /></a>
      @if($client->selfie_path)
        <a class="dashboard-text-link" href="{{ route('admin.registration-document.selfie', $client) }}" target="_blank" rel="noopener">Voir le selfie <x-icon name="arrow-up-right" /></a>
      @else
        <span>Selfie manquant</span>
      @endif
      @if($client->status === 'approved')
        <span class="request-status request-status--approved">Activé</span>
      @elseif($client->selfie_path)
        <form method="post" action="{{ route('admin.registration-document.activate', $client) }}">@csrf<button class="button" type="submit">Activer le compte</button></form>
        <details style="flex-basis:100%">
          <summary style="cursor:pointer;color:#a74031;font-weight:700">Rejeter la demande</summary>
          <form method="post" action="{{ route('admin.registration-document.reject', $client) }}" style="display:grid;gap:8px;margin-top:10px">
            @csrf
            <label for="reason-{{ $client->id }}">Motif du rejet (visible par le client)</label>
            <textarea id="reason-{{ $client->id }}" name="reason" rows="3" maxlength="1000" required placeholder="Ex. : la photo de la carte est illisible."></textarea>
            <button class="button" type="submit" style="justify-self:start">Confirmer le rejet</button>
          </form>
        </details>
      @endif
    </div>
  @empty
    <section class="dashboard-empty-state"><span class="dashboard-empty-icon"><x-icon name="file" /></span><div><h2>Aucun document reçu</h2><p>Les PDF transmis par les clients apparaîtront ici.</p></div></section>
  @endforelse
  {{ $clients->links() }}
@endsection
