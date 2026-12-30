@if(auth()->user()->status === 'approved')
  <p class="dashboard-flash" role="status">Votre compte est activé. Vous pouvez désormais <a class="dashboard-text-link" href="{{ route('client.requests.create') }}">demander l’ouverture d’un compte</a> en choisissant le type souhaité.</p>
@elseif(auth()->user()->status === 'rejected')
  <div class="dashboard-alert" role="alert"><strong>Vos documents n’ont pas été validés.</strong><br>Motif : {{ auth()->user()->status_reason }}<br>Veuillez les <a class="dashboard-text-link" href="{{ route('client.registration-document') }}">soumettre à nouveau</a>.</div>
@endif
