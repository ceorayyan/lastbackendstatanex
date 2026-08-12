@extends('emails.layout')

@section('subject', "{$code} is your verification code")

@section('preheader', "Your verification code is {$code} — it expires in {$expiresInMinutes} minutes.")

@section('heading', 'Verify your email')

@section('identity')
    Verification requested for <strong>{{ $email }}</strong>
@endsection

@section('content')
    <p style="margin:0 0 20px;">Hi {{ $name }},</p>
    <p style="margin:0 0 24px;">Use the verification code below to finish creating your {{ $appName }} account.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
        <tr>
            <td align="center">
                <table role="presentation" cellpadding="0" cellspacing="0" style="background-color:#f8f9fa;border:1px solid #e8eaed;border-radius:12px;">
                    <tr>
                        <td style="padding:18px 36px;font-family:'Courier New',Courier,monospace;font-size:34px;font-weight:700;letter-spacing:10px;color:#1a5f7a;">
                            {{ $code }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 4px;">Copy this code into the {{ $appName }} sign-up page to confirm your account.</p>
    <p style="margin:0;color:#5f6368;">This code expires in {{ $expiresInMinutes }} minutes.</p>
@endsection

@section('disclaimer')
    If you didn't try to create a {{ $appName }} account, you can safely ignore this email — no account will be created without this code.
@endsection
