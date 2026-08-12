<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    {{-- Force light rendering everywhere: colors below are hardcoded, and
         letting mail clients auto-apply their own dark mode inverts them
         inconsistently. --}}
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>@yield('subject', $appName ?? 'StataNex.Ai')</title>
    <!--[if mso]>
    <style>table, td { font-family: Arial, sans-serif !important; }</style>
    <![endif]-->
    <style>
        body { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
        img { border:0; outline:none; text-decoration:none; }
        a { color:#1a5f7a; }
        @media only screen and (max-width:520px) {
            .email-container { width:100% !important; border-radius:0 !important; }
            .email-padding { padding-left:24px !important; padding-right:24px !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f1f3f4;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    {{-- Preheader: the short preview text inbox lists show next to the subject. Padded
         with hidden characters so clients don't fall back to showing body content instead. --}}
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;font-size:1px;line-height:1px;color:#f1f3f4;">
        @yield('preheader', '')
        &nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f1f3f4;">
        <tr>
            <td align="center" style="padding:40px 16px;">
                <table role="presentation" width="480" cellpadding="0" cellspacing="0" class="email-container" style="max-width:480px;width:100%;background-color:#ffffff;border-radius:16px;box-shadow:0 1px 3px rgba(60,64,67,.15),0 4px 12px rgba(60,64,67,.08);overflow:hidden;">

                    {{-- Brand --}}
                    <tr>
                        <td class="email-padding" style="padding:36px 40px 0;text-align:center;">
                            @if(!empty($logoUrl))
                                <img src="{{ $logoUrl }}" alt="{{ $appName }}" style="height:32px;width:auto;max-width:200px;">
                            @else
                                <span style="font-size:18px;font-weight:700;color:#1a5f7a;letter-spacing:-.02em;">{{ $appName }}</span>
                            @endif
                        </td>
                    </tr>

                    {{-- Heading --}}
                    <tr>
                        <td class="email-padding" style="padding:28px 40px 0;text-align:center;">
                            <h1 style="margin:0;font-size:22px;line-height:30px;font-weight:600;color:#202124;">@yield('heading')</h1>
                        </td>
                    </tr>

                    {{-- Identity strip (who / which account this is about) --}}
                    @hasSection('identity')
                    <tr>
                        <td class="email-padding" style="padding:22px 40px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8f9fa;border-radius:12px;">
                                <tr>
                                    <td style="padding:14px 16px;">
                                        <table role="presentation" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td style="width:36px;height:36px;min-width:36px;border-radius:50%;background-color:{{ $badgeColor ?? '#1a5f7a' }};text-align:center;">
                                                    <span style="display:inline-block;line-height:36px;color:#ffffff;font-size:15px;font-weight:600;">{{ $badgeInitial ?? '?' }}</span>
                                                </td>
                                                <td style="padding-left:12px;font-size:13px;line-height:18px;color:#3c4043;">
                                                    @yield('identity')
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    @endif

                    {{-- Body --}}
                    <tr>
                        <td class="email-padding" style="padding:26px 40px 4px;font-size:14px;line-height:22px;color:#3c4043;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Disclaimer --}}
                    <tr>
                        <td class="email-padding" style="padding:8px 40px 36px;font-size:12px;line-height:18px;color:#5f6368;">
                            @yield('disclaimer', "If you didn't request this, you can safely ignore this email.")
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="email-padding" style="background-color:#f8f9fa;padding:20px 40px;text-align:center;font-size:12px;color:#80868b;border-top:1px solid #ececec;">
                            &copy; {{ date('Y') }} {{ $appName }}. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
