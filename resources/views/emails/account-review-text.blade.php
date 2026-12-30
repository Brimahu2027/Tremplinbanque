Tremplin Banque

Bonjour {!! $user->first_name !!},

@if($user->status === 'approved')
Vos documents ont été validés. Vous pouvez désormais effectuer une demande d’ouverture de compte en précisant le type de compte souhaité :
{{ route('client.requests.create') }}
@else
Nous n’avons pas pu valider votre dossier. Motif : {!! $user->status_reason !!}
Veuillez soumettre à nouveau vos documents :
{{ route('client.registration-document') }}
@endif

support@tremplinbanque.com
