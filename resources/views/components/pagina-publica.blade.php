@props(['titulo'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $titulo }} · rutapyme</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #111827; background: #f3f4f6; line-height: 1.6; }
        .hoja { max-width: 820px; margin: 24px auto; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 32px; }
        .marca { color: #b45309; font-weight: 800; font-size: 20px; }
        h1 { margin: 10px 0 0; font-size: 24px; line-height: 1.3; }
        h2 { margin: 28px 0 6px; font-size: 17px; }
        p, ul { margin: 8px 0; }
        li { margin: 4px 0; }
        a { color: #2563eb; }
        .muted { color: #6b7280; font-size: 14px; }
        @media (max-width: 640px) { .hoja { margin: 0; padding: 20px; border: 0; border-radius: 0; } }
    </style>
</head>
<body>
    <main class="hoja">
        <div class="marca">rutapyme</div>
        <h1>{{ $titulo }}</h1>
        {{ $slot }}
    </main>
</body>
</html>
