@extends('layouts.dashboard')

@section('title', 'Documents d’inscription')

@section('content')
  <div class="dashboard-page-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span> ADMINISTRATION</p><h1>Documents d’inscription</h1><p>Consultez les PDF transmis par les clients.</p></div></div>
  @forelse($clients as $client)
    <div class="request-list-card">
      <span class="request-list-icon"><x-icon name="file" /></span>
      <span class="request-list-main"><strong>{{ $client->first_name }} {{ $client->last_name }}</strong><small>{{ $client->email }} · {{ $client->registration_pdf_submitted_at?->format('d/m/Y H:i') }}</small></span>
      <a class="dashboard-text-link" href="{{ route('admin.registration-document.show', $client) }}" target="_blank" rel="noopener">Ouvrir le PDF <x-icon name="arrow-up-right" /></a>
    </div>
  @empty
    <section class="dashboard-empty-state"><span class="dashboard-empty-icon"><x-icon name="file" /></span><div><h2>Aucun document reçu</h2><p>Les PDF transmis par les clients apparaîtront ici.</p></div></section>
  @endforelse
  {{ $clients->links() }}
@endsection
