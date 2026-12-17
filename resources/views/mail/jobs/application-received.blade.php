@extends('layouts.mail')

@section('content')
<h1 class="content-title">¡Recibimos tu postulación!</h1>

<p class="content-text">Hola <strong>{{ $application->first_name }}</strong>,</p>
<p class="content-text">
    Gracias por tu interés en formar parte de <strong>Daryza</strong>. Recibimos tu postulación
    para el puesto de <strong>{{ $application->job['title'] ?? 'la oferta seleccionada' }}</strong>@if (!empty($application->job['place']['name'])) en <strong>{{ $application->job['place']['name'] }}</strong>@endif.
</p>
<p class="content-text">
    Nuestro equipo de Gestión Humana revisará tu perfil. Si cumples con lo que buscamos,
    nos pondremos en contacto contigo por correo o teléfono.
</p>
<p class="content-text" style="font-size: 14px; color: #6c757d;">
    Si no realizaste esta postulación, puedes ignorar este correo.
</p>
@endsection
