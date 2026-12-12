@extends('emails.layouts.base')

@section('content')
    <p>Recebemos um pedido para criar uma nova senha.</p>
    <p><a href="{{ $actionUrl }}" style="display:inline-block;background:#c2410c;color:#ffffff;padding:12px 20px;border-radius:8px;text-decoration:none;font-weight:bold">{{ $actionText }}</a></p>
    <p>O link vale por 60 minutos. Se você não pediu, ignore este e-mail.</p>
    <p style="font-size:12px;color:#475569;word-break:break-all">Se o botão não abrir, copie este endereço: {{ $actionUrl }}</p>
@endsection
