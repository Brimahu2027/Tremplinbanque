@extends('layouts.dashboard')

@section('title', 'Document d’inscription')

@section('content')
  <div class="dashboard-page-heading"><div><p class="eyebrow"><span class="eyebrow-line"></span> INSCRIPTION</p><h1>Votre document</h1><p>Ajoutez le fichier PDF demandé pour votre inscription.</p></div></div>
  @if(session('success'))<p class="dashboard-flash" role="status">{{ session('success') }}</p>@endif
  @include('partials.review-result')
  <section class="dashboard-empty-state">
    <span class="dashboard-empty-icon"><x-icon name="file" /></span>
    <div>
      @if(auth()->user()->registration_pdf_path && auth()->user()->selfie_path)
        <h2>Documents transmis</h2>
        <p>{{ auth()->user()->status === 'approved' ? 'Votre compte est activé.' : 'Vos documents sont en cours d’examen.' }}</p>
      @else
        <h2>Transmettre vos documents</h2>
        <form method="post" action="{{ route('client.registration-document.store') }}" enctype="multipart/form-data" class="admin-login-form">
          @csrf
          @unless(auth()->user()->registration_pdf_path)
            <label for="registration-document">PDF de votre carte, 10 Mo maximum</label>
            <input id="registration-document" name="document" type="file" accept="application/pdf,.pdf" required>
            @error('document')<p class="field-error" role="alert">{{ $message }}</p>@enderror
          @endunless
          @unless(auth()->user()->selfie_path)
            <label>Photo selfie</label>
            <video id="selfie-video" autoplay playsinline muted hidden style="width:100%;max-width:360px;border-radius:8px"></video>
            <img id="selfie-preview" alt="Aperçu de votre selfie" hidden style="width:100%;max-width:360px;border-radius:8px">
            <button class="button" type="button" id="selfie-start">Ouvrir la caméra</button>
            <button class="button" type="button" id="selfie-take" hidden>Prendre la photo</button>
            <p id="selfie-help" role="status"></p>
            <input id="selfie-file" name="selfie" type="file" accept="image/jpeg,image/png" capture="user" hidden>
            @error('selfie')<p class="field-error" role="alert">{{ $message }}</p>@enderror
          @endunless
          <button class="button" type="submit">Transmettre <x-icon name="arrow-up-right" /></button>
        </form>
      @endif
    </div>
  </section>
  <style>.admin-login-form [hidden]{display:none!important}</style>
  <script>
  (() => {
    const $ = (id) => document.getElementById(id);
    const start = $('selfie-start');
    if (!start) return;
    const video = $('selfie-video'), take = $('selfie-take'), preview = $('selfie-preview'), input = $('selfie-file'), help = $('selfie-help');
    let stream = null;
    const stop = () => { stream?.getTracks().forEach((t) => t.stop()); stream = null; video.hidden = take.hidden = true; };

    start.addEventListener('click', async () => {
      help.textContent = '';
      try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
        video.srcObject = stream;
        video.hidden = take.hidden = false;
        preview.hidden = start.hidden = true;
        input.value = '';
      } catch (e) {
        help.textContent = 'Caméra indisponible. Autorisez-la dans le navigateur, ou ajoutez la photo ci-dessous.';
        input.hidden = false;
      }
    });

    take.addEventListener('click', () => {
      if (!video.videoWidth) return;
      const canvas = document.createElement('canvas');
      canvas.width = video.videoWidth;
      canvas.height = video.videoHeight;
      canvas.getContext('2d').drawImage(video, 0, 0);
      canvas.toBlob((blob) => {
        const data = new DataTransfer();
        data.items.add(new File([blob], 'selfie.jpg', { type: 'image/jpeg' }));
        input.files = data.files;
        preview.src = URL.createObjectURL(blob);
        preview.hidden = start.hidden = false;
        start.textContent = 'Reprendre la photo';
        stop();
      }, 'image/jpeg', 0.9);
    });
    window.addEventListener('pagehide', stop);
  })();
  </script>
@endsection
