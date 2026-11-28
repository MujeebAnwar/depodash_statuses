<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'OmniRecord')</title>
</head>
<body style="margin:0;padding:0;background:#fafaf8;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#fafaf8;">
        <tr>
            <td align="center" style="padding:32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e2e2dc;border-radius:8px;">
                    <tr>
                        <td style="padding:28px 28px 0;">
                            <a href="{{ route('status') }}" style="text-decoration:none;">
                                <img src="{{ asset('images/omnirecord-horizontal.png') }}" alt="OmniRecord" width="168" style="display:block;width:168px;height:auto;border:0;">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 28px 28px;font-family:Montserrat,Arial,sans-serif;color:#14171f;font-size:16px;line-height:1.5;">
                            @yield('content')
                        </td>
                    </tr>
                </table>
                <p style="max-width:560px;margin:16px 0 0;font-family:Montserrat,Arial,sans-serif;font-size:13px;line-height:1.5;color:#676c7a;">OmniRecord system status</p>
            </td>
        </tr>
    </table>
</body>
</html>
