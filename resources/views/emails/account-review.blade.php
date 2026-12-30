@extends('emails.layout')

@section('content')
  <p style="margin:0 0 10px;color:#087e63;font-size:12px;font-weight:bold;letter-spacing:1px;">VOTRE DOSSIER</p>
  @if($user->status === 'approved')
    <h1 style="margin:0 0 16px;color:#06283d;font-size:26px;line-height:1.25;">Votre compte est activé</h1>
    <p style="margin:0 0 18px;color:#526b75;font-size:15px;line-height:1.6;">Bonjour {{ $user->first_name }}, vos documents ont été validés. Vous pouvez désormais effectuer une demande d’ouverture de compte en précisant le type de compte souhaité.</p>
    <p style="margin:0;"><a href="{{ route('client.requests.create') }}" style="display:inline-block;padding:13px 22px;background:#06283d;color:#ffffff;border-radius:5px;text-decoration:none;font-weight:bold;">Demander l’ouverture d’un compte</a></p>
  @else
    <h1 style="margin:0 0 16px;color:#06283d;font-size:26px;line-height:1.25;">Vos documents sont à soumettre à nouveau</h1>
    <p style="margin:0 0 12px;color:#526b75;font-size:15px;line-height:1.6;">Bonjour {{ $user->first_name }}, nous n’avons pas pu valider votre dossier pour le motif suivant :</p>
    <p style="margin:0 0 18px;padding:14px;background:#fff8e8;color:#06283d;font-size:15px;line-height:1.6;">{!! nl2br(e($user->status_reason)) !!}</p>
    <p style="margin:0;"><a href="{{ route('client.registration-document') }}" style="display:inline-block;padding:13px 22px;background:#06283d;color:#ffffff;border-radius:5px;text-decoration:none;font-weight:bold;">Soumettre à nouveau mes documents</a></p>
  @endif
@endsection
