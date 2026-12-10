@extends('layouts.mail')

@section('title', 'Restablecer contraseña del panel')

@section('content')
<p class="content-text">Hola <strong>{{ $username }}</strong>,</p>

<p class="content-text">
    Recibimos una solicitud para crear o restablecer la contraseña de tu cuenta del panel de Daryza.
</p>

<div style="text-align: center; margin: 25px 0;">
    <a href="{{ $url }}" style="display: inline-block; padding: 14px 30px; background-color: #000000; color: #ffffff !important; text-decoration: none; border-radius: 16px; font-weight: bold; font-size: 16px;"><span style="color: #ffffff;">Crear contraseña</span></a>
</div>

<p class="content-text">
    Este enlace caduca en {{ $minutes }} minutos. Si el botón no funciona, copia y pega este enlace en tu navegador:
</p>

<p class="content-text" style="font-size: 12px; word-break: break-all;">
    <a href="{{ $url }}" style="color: #007bff;">{{ $url }}</a>
</p>

<p class="content-text" style="font-size: 13px; color: #666; line-height: 1.5;">
    Si no lo pediste, ignora este correo: tu contraseña no cambiará.
</p>

<p class="content-text" style="margin-top: 30px;">
    Equipo <strong>Daryza</strong>
</p>
@endsection
