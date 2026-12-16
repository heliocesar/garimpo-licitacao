<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>@yield('title')</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.45; }
        h1 { font-size: 14px; text-align: center; text-transform: uppercase; margin: 0 0 12px; }
        h2 { font-size: 12px; margin: 16px 0 8px; }
        p { margin: 0 0 8px; text-align: justify; }
        .meta { font-size: 10px; border: 1px solid #cbd5e1; padding: 8px; margin-bottom: 14px; }
        .assinatura { margin-top: 48px; text-align: center; }
        .linha { border-top: 1px solid #0f172a; width: 260px; margin: 40px auto 6px; }
        .small { font-size: 9px; color: #475569; }
        .center { text-align: center; }
    </style>
</head>
<body>
    @yield('content')
</body>
</html>
