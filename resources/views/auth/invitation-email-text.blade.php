{{ $restaurantName }} — Bienvenue dans votre équipe

{{ $greeting }}

@foreach($introLines as $line)
{{ $line }}

@endforeach
{{ $actionText }} : {!! $actionUrl !!}

@foreach($outroLines as $line)
{{ $line }}

@endforeach
À bientôt,
L'équipe de {{ $restaurantName }}

Propulsé par Qreatery
