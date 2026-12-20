<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Advertisement</title>
    <style>html,body{margin:0;padding:0;overflow:hidden;background:transparent}body{display:flex;justify-content:center}</style>
</head>
<body>
    <script>
        atOptions = {
            'key': @js($key),
            'format': 'iframe',
            'height': {{ $height }},
            'width': {{ $width }},
            'params': {}
        };
    </script>
    <script src="https://{{ $host }}/{{ rawurlencode($key) }}/invoke.js"></script>
</body>
</html>
