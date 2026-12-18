<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $subject }}</title></head>
<body style="margin:0;padding:24px 12px;background:#f3f4f6;font-family:Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:16px;border-top:6px solid {{ $brandColor }};">
            <tr><td align="center" style="padding:32px 24px 16px;">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandName }}" width="64" height="64" style="display:block;object-fit:contain;margin-bottom:12px;">
                @endif
                <h1 style="margin:0;color:{{ $brandColor }};font-size:24px;">{{ $brandName }}</h1>
                <p style="margin:10px 0 0;color:#6b7280;font-size:14px;">Réinitialisation de votre mot de passe</p>
            </td></tr>
            <tr><td style="padding:12px 32px 32px;font-size:16px;line-height:1.6;">
                <h2 style="margin:0 0 16px;font-size:20px;">{{ $greeting }}</h2>
                @foreach($introLines as $line)
                    <p>{{ $line }}</p>
                @endforeach
                <p style="text-align:center;margin:28px 0;"><a href="{{ $actionUrl }}" style="display:inline-block;padding:14px 22px;background:{{ $brandColor }};color:#ffffff;border-radius:8px;text-decoration:none;font-weight:bold;">{{ $actionText }}</a></p>
                @foreach($outroLines as $line)
                    <p style="font-size:14px;color:#4b5563;">{{ $line }}</p>
                @endforeach
                <p style="font-size:13px;color:#6b7280;">Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :</p>
                <p style="font-size:12px;word-break:break-all;"><a href="{{ $actionUrl }}" style="color:{{ $brandColor }};">{{ $actionUrl }}</a></p>
                <p style="margin-top:24px;font-size:14px;">{{ $salutation }}</p>
            </td></tr>
        </table>
        <p style="font-size:12px;color:#6b7280;">Qreatery — Votre espace restaurant</p>
    </td></tr></table>
</body>
</html>
