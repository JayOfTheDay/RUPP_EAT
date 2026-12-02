<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @yield('head')
    <title>@yield('title', 'Payment') · RUPP Eat</title>
    <style>
        :root { --green: #1f4d3a; --gold: #d4a62a; --cream: #f6f3ec; --text: #1c2b24; --muted: #6b7a72; --red: #b3261e; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--cream); color: var(--text); }
        header { background: var(--green); color: #fff; padding: 20px 16px; text-align: center; }
        header b { color: var(--gold); }
        main { max-width: 440px; margin: 0 auto; padding: 20px 16px 40px; }
        .card { background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,.06); }
        .amount { font-size: 34px; font-weight: 800; margin: 4px 0 2px; }
        .muted { color: var(--muted); font-size: 14px; }
        .test { background: #fff4d6; border: 2px dashed var(--gold); color: #6b4e00; border-radius: 12px; padding: 12px; font-weight: 700; font-size: 14px; margin-bottom: 16px; }
        button, .btn { display: block; width: 100%; border: 0; border-radius: 12px; padding: 15px; font-size: 16px; font-weight: 700; margin-top: 12px; text-align: center; text-decoration: none; cursor: pointer; }
        .primary { background: var(--green); color: #fff; }
        .danger { background: #fff; color: var(--red); border: 2px solid var(--red); }
        .ok { color: var(--green); } .bad { color: var(--red); }
        .icon { font-size: 52px; text-align: center; }
    </style>
</head>
<body>
<header><span style="font-size:20px;font-weight:800">RUPP <b>Eat</b></span></header>
<main>@yield('content')</main>
</body>
</html>
