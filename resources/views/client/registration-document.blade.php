@extends('layouts.dashboard')

@section('title', 'Document d’inscription')

@section('content')
  <div class="dashboard-page-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span> INSCRIPTION</p><h1>Votre document</h1><p>Ajoutez le fichier PDF demandé pour votre inscription.</p></div></div>
  @if(session('success'))<p class="dashboard-flash" role="status">{{ session('success') }}</p>@endif
  <section class="dashboard-empty-state">
    <span class="dashboard-empty-icon"><x-icon name="file" /></span>
    <div>
      @if(auth()->user()->registration_pdf_path)
        <h2>Document transmis</h2>
        <p>Votre PDF a été enregistré le {{ auth()->user()->registration_pdf_submitted_at?->format('d/m/Y à H:i') }}.</p>
      @else
        <h2>Soumettre un PDF</h2>
        <form method="post" action="{{ route('client.registration-document.store') }}" enctype="multipart/form-data" class="admin-login-form">
          @csrf
          <label for="registration-document">Fichier PDF, 10 Mo maximum</label>
          <input id="registration-document" name="document" type="file" accept="application/pdf,.pdf" required>
          @error('document')<p class="field-error" role="alert">{{ $message }}</p>@enderror
          <button class="button" type="submit">Transmettre le document <x-icon name="arrow-up-right" /></button>
        </form>
      @endif
    </div>
  </section>
@endsection
