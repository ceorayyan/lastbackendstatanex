@extends('emails.layout')

@section('subject', "Welcome to {$appName}")

@section('preheader', "Your {$appName} account is ready — your login details are inside.")

@section('heading', 'Your account is ready')

@section('identity')
    Account created for <strong>{{ $user->email }}</strong>
@endsection

@section('content')
    <p style="margin:0 0 20px;">Hi {{ $user->name }},</p>
    <p style="margin:0 0 20px;">Your account has been created and is ready to use. Sign in with the email above and this temporary password:</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" style="background-color:#f8f9fa;border:1px solid #e8eaed;border-radius:12px;">
                    <tr>
                        <td style="padding:16px 28px;font-family:'Courier New',Courier,monospace;font-size:19px;font-weight:700;letter-spacing:1px;color:#1a5f7a;white-space:nowrap;">
                            {{ $password }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 24px;color:#5f6368;">Tip: select and copy the password above rather than retyping it, and we recommend changing it after your first login.</p>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
        <tr>
            <td style="border-radius:8px;background-color:#1a5f7a;">
                <a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 28px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">Log in to {{ $appName }}</a>
            </td>
        </tr>
    </table>

    <p style="margin:0;color:#5f6368;">Or copy and paste this link into your browser:<br><span style="word-break:break-all;">{{ $loginUrl }}</span></p>
@endsection

@section('disclaimer')
    Questions? Reply to this email and our team will help you get started.
@endsection
