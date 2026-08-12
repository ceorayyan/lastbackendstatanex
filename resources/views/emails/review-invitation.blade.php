@extends('emails.layout')

@section('subject', "{$inviter->name} invited you to join a review")

@section('preheader', "{$inviter->name} invited you to join \"{$review->title}\" on {$websiteName}.")

@section('heading', "You're invited to collaborate")

@section('identity')
    Invited by <strong>{{ $inviter->name }}</strong>
@endsection

@section('content')
    <p style="margin:0 0 20px;">Hi{{ $invitee ? ' ' . $invitee->name : '' }},</p>
    <p style="margin:0 0 20px;"><strong>{{ $inviter->name }}</strong> has invited you to join a systematic review on {{ $websiteName }} as a <strong>{{ $role }}</strong>.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f8f9fa;border:1px solid #e8eaed;border-radius:12px;margin:0 0 20px;">
        <tr>
            <td style="padding:16px 20px;">
                <p style="margin:0 0 6px;font-size:15px;font-weight:600;color:#202124;">{{ $review->title }}</p>
                @if($review->description)
                    <p style="margin:0 0 10px;font-size:13px;color:#5f6368;">{{ $review->description }}</p>
                @endif
                <p style="margin:0;font-size:12px;color:#5f6368;">Your role: <strong style="color:#3c4043;">{{ ucfirst($role) }}</strong></p>
            </td>
        </tr>
    </table>

    @if($customMessage)
        <p style="margin:0 0 20px;padding:12px 16px;background-color:#fff8e1;border-left:3px solid #f9ab00;border-radius:4px;color:#3c4043;font-style:italic;">
            &ldquo;{{ $customMessage }}&rdquo;
        </p>
    @endif

    @if(!$isRegistered)
        <p style="margin:0 0 20px;color:#5f6368;">You'll need a {{ $websiteName }} account first — sign up and you'll be added to the review automatically.</p>
    @endif

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
        <tr>
            <td style="border-radius:8px;background-color:#1a5f7a;">
                <a href="{{ $acceptUrl }}" style="display:inline-block;padding:12px 28px;font-size:14px;font-weight:600;color:#ffffff;text-decoration:none;">
                    {{ $isRegistered ? 'Open review' : 'Sign up & join review' }}
                </a>
            </td>
        </tr>
    </table>

    <p style="margin:0;color:#5f6368;">Or copy and paste this link into your browser:<br><span style="word-break:break-all;">{{ $acceptUrl }}</span></p>
@endsection

@section('disclaimer')
    If you weren't expecting this invitation, you can safely ignore this email.
@endsection
