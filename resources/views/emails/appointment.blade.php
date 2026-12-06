<!DOCTYPE html>
<html lang="en">
<body style="margin:0;padding:0;background:#f2f6f5;font-family:'Trebuchet MS','Segoe UI',Arial,sans-serif;color:#17302e;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f6f5;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #d8e2e0;border-radius:8px;">
<tr><td style="padding:24px 28px 8px;">
    <div style="font-size:14px;color:#5b6e6b;">{{ $clinic }}</div>
    <h1 style="margin:6px 0 0;font-size:22px;">
        {{ $cancelled ? 'Your appointment has been cancelled' : 'Your appointment is confirmed' }}
    </h1>
</td></tr>
<tr><td style="padding:12px 28px;">
    <p style="margin:0 0 14px;">Dear {{ $appointment->client_name }},</p>
    @if ($cancelled)
        <p style="margin:0 0 14px;">This is to confirm that the appointment below has been cancelled. The time slot has been released.</p>
    @else
        <p style="margin:0 0 14px;">Thank you for booking with us. Your appointment details are below. Please keep your reference code.</p>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #d8e2e0;">
        @foreach ($rows as $label => $value)
        <tr>
            <td style="padding:9px 0;border-bottom:1px solid #d8e2e0;color:#5b6e6b;width:130px;vertical-align:top;">{{ $label }}</td>
            <td style="padding:9px 0;border-bottom:1px solid #d8e2e0;font-weight:bold;">{{ $value }}</td>
        </tr>
        @endforeach
    </table>

    @unless ($cancelled)
        <div style="margin:18px 0 0;padding:12px 14px;background:#fff4d6;border:1px solid #f0d58a;border-radius:6px;color:#5c3d00;font-size:14px;">
            <strong>Important reminder:</strong> This appointment cannot be edited or rescheduled.
            To change the date or time, please cancel it and book a new appointment.
        </div>
        <p style="margin:18px 0 6px;">
            <a href="{{ $viewUrl }}" style="color:#0b6e6a;font-weight:bold;">View your appointment</a>
        </p>
        <p style="margin:0 0 6px;">
            <a href="{{ $cancelUrl }}" style="color:#b42318;font-weight:bold;">Cancel this appointment</a>
        </p>
    @else
        <p style="margin:18px 0 6px;">
            <a href="{{ $bookUrl }}" style="color:#0b6e6a;font-weight:bold;">Book a new appointment</a>
        </p>
    @endunless
</td></tr>
<tr><td style="padding:12px 28px 24px;color:#5b6e6b;font-size:13px;">
    This is an automated message. Please do not share your cancellation link with others.
</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
