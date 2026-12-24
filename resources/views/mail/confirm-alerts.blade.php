<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Confirm your email</title>
</head>
<body style="margin:0;padding:0;background:#f6f6fa;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Arial,sans-serif;color:#0d1226;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f6fa;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:20px;">
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0;font-size:20px;font-weight:800;letter-spacing:-0.3px;">jobs<span style="color:#5a45f5;">right</span>away</p>
                            <h1 style="margin:20px 0 8px;font-size:24px;line-height:1.25;font-weight:800;">Confirm your email</h1>
                            <p style="margin:0 0 24px;font-size:15px;line-height:1.6;color:#5b6283;">Someone asked for {{ $profile->alert_frequency }} job alerts at this address on {{ $siteName }}. If it was you, confirm and we’ll start sending matching jobs.</p>
                            <a href="{{ $confirmUrl }}" style="display:inline-block;background:#5a45f5;color:#ffffff;text-decoration:none;font-weight:700;font-size:15px;border-radius:99px;padding:14px 28px;">Confirm my email</a>
                            <p style="margin:24px 0 0;font-size:13px;line-height:1.6;color:#5b6283;">The link works for {{ $validDays }} days. If this wasn’t you, ignore this email and you won’t get any alerts.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
