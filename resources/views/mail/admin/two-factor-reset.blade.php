@extends('layouts.mail')

@section('title', 'Tu verificación en dos pasos fue reiniciada')

@section('content')
<p class="content-text">Hola <strong>{{ $username }}</strong>,</p>

<p class="content-text">
    Un administrador reinició la <strong>verificación en dos pasos</strong> de tu cuenta del panel de Daryza.
</p>

<p class="content-text">
    Entra con tu correo y tu contraseña de siempre. El panel te pedirá configurarla de nuevo con la app
    autenticadora de tu teléfono.
</p>

<div style="text-align: center; margin: 25px 0;">
    <a href="{{ $loginUrl }}" style="display: inline-block; padding: 14px 30px; background-color: #000000; color: #ffffff !important; text-decoration: none; border-radius: 16px; font-weight: bold; font-size: 16px;"><span style="color: #ffffff;">Entrar al panel</span></a>
</div>

<p class="content-text">
    ¿No recuerdas tu contraseña? <a href="{{ $forgotPasswordUrl }}" style="color: #007bff; text-decoration: underline;">Crea una nueva aquí</a>.
</p>

<p class="content-text" style="font-size: 13px; color: #666; line-height: 1.5;">
    <strong>Si no pediste este cambio, avisa de inmediato a un administrador.</strong>
</p>

<p class="content-text" style="margin-top: 30px;">
    Equipo <strong>Daryza</strong>
</p>
@endsection
