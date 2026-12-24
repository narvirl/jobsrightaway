{{-- Stands alone on purpose: it must render even when the database is unreachable or the app is down. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Something went wrong on our side · {{ config('seo.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f6f6fa; color: #0d1226; font: 16px/1.6 system-ui, sans-serif; }
        main { max-width: 30rem; padding: 2rem 1.25rem; text-align: center; }
        h1 { margin: 0 0 .75rem; font-size: 2rem; line-height: 1.2; }
        p { margin: 0 0 1.5rem; color: #5b6283; }
        a { color: #4b37e0; font-weight: 600; }
        .button { display: inline-block; padding: .75rem 1.5rem; border-radius: 99px; background: #5a45f5; color: #fff; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <h1>Something went wrong on our side</h1>
        <p>Please try again in a moment. If it keeps happening, email us and we will look into it.</p>
        <p><a class="button" href="">Try again</a></p>
        <p><a href="mailto:{{ config('seo.contact_email') }}">{{ config('seo.contact_email') }}</a></p>
    </main>
</body>
</html>
