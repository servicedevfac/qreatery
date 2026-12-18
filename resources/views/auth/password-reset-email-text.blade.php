{{ $brandName }} — Réinitialisation de votre mot de passe

{{ $greeting }}
@foreach($introLines as $line)
{{ $line }}
@endforeach

{{ $actionText }} :
{!! $actionUrl !!}

@foreach($outroLines as $line)
{{ $line }}
@endforeach

{{ $salutation }}
