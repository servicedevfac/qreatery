<!DOCTYPE html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $subject }}</title></head>
<body style="margin:0;padding:24px 12px;background-color:#f3f4f6;font-family:Arial,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
        <tr><td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border-radius:16px;border-top:6px solid {{ $brandColor }};">
                <tr><td align="center" style="padding:32px 24px 16px;">
                    @if($restaurantLogoUrl)
                        <img src="{{ $restaurantLogoUrl }}" alt="{{ $restaurantName }}" width="64" height="64" style="display:block;border-radius:12px;object-fit:cover;margin-bottom:12px;">
                    @else
                        <div style="width:64px;height:64px;line-height:64px;border-radius:12px;background-color:{{ $brandColor }};color:#ffffff;font-size:28px;font-weight:bold;">{{ $restaurantInitial }}</div>
                    @endif
                    <h1 style="margin:16px 0 0;font-size:24px;color:{{ $brandColor }};">{{ $restaurantName }}</h1>
                    <p style="margin:8px 0 0;color:#6b7280;font-size:14px;">Bienvenue dans votre équipe</p>
                </td></tr>
                <tr><td style="padding:8px 32px 32px;font-size:16px;line-height:1.6;">
                    <h2 style="font-size:20px;margin:0 0 16px;">{{ $greeting }}</h2>
                    @foreach($introLines as $line)
                        <p style="margin:0 0 16px;">{{ $line }}</p>
                    @endforeach
                    <table role="presentation" cellspacing="0" cellpadding="0" style="margin:24px auto;">
                        <tr><td align="center" bgcolor="{{ $brandColor }}" style="border-radius:8px;background-color:{{ $brandColor }};">
                            <a href="{{ $actionUrl }}" style="display:inline-block;padding:14px 24px;color:#ffffff;text-decoration:none;font-weight:bold;">{{ $actionText }}</a>
                        </td></tr>
                    </table>
                    @foreach($outroLines as $line)
                        <p style="margin:0 0 16px;color:#6b7280;font-size:14px;">{{ $line }}</p>
                    @endforeach
                    <p style="margin:24px 0 0;">À bientôt,<br><strong>L'équipe de {{ $restaurantName }}</strong></p>
                    <p style="margin:24px 0 0;font-size:12px;color:#6b7280;">Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur :</p>
                    <a href="{{ $actionUrl }}" style="font-size:12px;word-break:break-all;color:{{ $brandColor }};">{{ $actionUrl }}</a>
                </td></tr>
            </table>
            <p style="font-size:12px;color:#6b7280;">{{ $restaurantName }} · Propulsé par Qreatery</p>
        </td></tr>
    </table>
</body>
</html>
