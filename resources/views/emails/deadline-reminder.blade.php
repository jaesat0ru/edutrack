<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $heading }}</title>
</head>
<body style="margin:0; padding:24px 12px; background:#f4f2fb; font-family:Roboto, Arial, sans-serif; color:#1b1b1b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:16px; overflow:hidden;">
        <tr>
            <td style="padding:18px 24px; background:#5938d9; color:#ffffff; font-size:20px; font-weight:700;">EduTrack</td>
        </tr>
        <tr>
            <td style="padding:24px;">
                <p style="margin:0 0 12px; font-size:15px;">Hi {{ $userName }},</p>
                <h1 style="margin:0 0 8px; font-size:20px; color:#5938d9;">{{ $heading }}</h1>
                <p style="margin:0 0 4px; font-size:16px; font-weight:600;">{{ $taskTitle }}</p>
                <p style="margin:0 0 20px; font-size:15px; color:#444444;">{{ $alertText }}</p>
                <a href="{{ $taskUrl }}" style="display:inline-block; padding:10px 20px; border-radius:12px; background:#5938d9; color:#ffffff; font-size:15px; font-weight:600; text-decoration:none;">Open the task</a>
                <p style="margin:24px 0 0; font-size:12px; color:#6b6b80;">You get this email because Email notifications is on in your EduTrack Settings. Switch it off there to stop these emails.</p>
            </td>
        </tr>
    </table>
</body>
</html>
