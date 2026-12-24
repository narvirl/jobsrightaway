<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $siteName }} job alert</title>
</head>
<body style="margin:0;padding:0;background:#f6f6fa;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Arial,sans-serif;color:#0d1226;">
    <div style="display:none;max-height:0;overflow:hidden;">{{ $jobs->count() }} new {{ \Illuminate\Support\Str::plural('job', $jobs->count()) }} matching {{ collect($profile->skills)->take(3)->implode(', ') ?: $profile->current_title }}</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f6fa;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
                    {{-- Header --}}
                    <tr>
                        <td style="background:#070a17;border-radius:20px 20px 0 0;padding:28px 32px;">
                            <p style="margin:0;font-size:20px;font-weight:800;color:#ffffff;letter-spacing:-0.3px;">jobs<span style="color:#c8f560;">right</span>away</p>
                            <h1 style="margin:18px 0 6px;font-size:26px;line-height:1.2;font-weight:800;color:#ffffff;">Hi {{ $profile->firstName() }}, {{ $jobs->count() }} new {{ \Illuminate\Support\Str::plural('match', $jobs->count()) }} for you</h1>
                            <p style="margin:0;font-size:14px;color:#a5a9c0;">Picked for your skills: {{ collect($profile->skills)->take(5)->implode(' · ') ?: $profile->current_title }}</p>
                        </td>
                    </tr>

                    {{-- Jobs --}}
                    <tr>
                        <td style="background:#ffffff;padding:12px 20px 8px;border-radius:0 0 20px 20px;">
                            @foreach ($jobs as $job)
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-bottom:1px solid #ecedf4;">
                                    <tr>
                                        <td width="52" valign="top" style="padding:16px 12px 16px 0;">
                                            <div style="width:44px;height:44px;border-radius:12px;background:hsl({{ $job->companyHue() }},70%,48%);color:#ffffff;font-weight:800;font-size:14px;line-height:44px;text-align:center;">{{ $job->companyInitials() }}</div>
                                        </td>
                                        <td valign="top" style="padding:16px 0;">
                                            <a href="{{ $jobUrl($job) }}" style="font-size:16px;font-weight:700;color:#0d1226;text-decoration:none;">{{ $job->title }}</a>
                                            <p style="margin:3px 0 8px;font-size:13px;color:#5b6283;">{{ $job->company }}@if ($job->location) · {{ \Illuminate\Support\Str::limit($job->location, 40) }}@endif</p>
                                            <p style="margin:0;font-size:12px;">
                                                <span style="display:inline-block;background:#f4f2ff;color:#4b37e0;border-radius:99px;padding:3px 10px;margin:0 4px 4px 0;">{{ $job->work_mode->label() }}</span>
                                                <span style="display:inline-block;background:#f6f6fa;color:#252c50;border-radius:99px;padding:3px 10px;margin:0 4px 4px 0;">{{ $job->job_type->label() }}</span>
                                                @if ($job->salaryLabel())
                                                    <span style="display:inline-block;background:#ecfdf5;color:#047857;border-radius:99px;padding:3px 10px;margin:0 4px 4px 0;">{{ $job->salaryLabel() }}</span>
                                                @endif
                                            </p>
                                        </td>
                                        <td width="80" valign="middle" align="right" style="padding:16px 0 16px 8px;">
                                            <a href="{{ $jobUrl($job) }}" style="display:inline-block;background:#5a45f5;color:#ffffff;font-size:13px;font-weight:700;text-decoration:none;border-radius:99px;padding:8px 14px;">View</a>
                                        </td>
                                    </tr>
                                </table>
                            @endforeach

                            <p style="text-align:center;margin:24px 0 20px;">
                                <a href="{{ $browseUrl }}" style="display:inline-block;background:#c8f560;color:#0d1226;font-size:15px;font-weight:800;text-decoration:none;border-radius:99px;padding:13px 28px;">Browse more jobs →</a>
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="padding:22px 24px;text-align:center;font-size:12px;line-height:1.6;color:#8a90ab;">
                            You get this {{ $profile->alert_frequency }} email because you created job alerts on {{ $siteName }}.<br>
                            <a href="{{ $unsubscribeUrl }}" style="color:#5b6283;">Unsubscribe</a> · <a href="{{ route('privacy') }}" style="color:#5b6283;">Privacy</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
