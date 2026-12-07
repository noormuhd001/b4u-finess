<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Session expired | NR Fitness</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; background: #f3f5f6; color: #20272e; font-family: Inter, system-ui, sans-serif; }
        main { width: min(440px, 100%); padding: 42px; border: 1px solid #e3e7ea; border-radius: 18px; background: #fff; box-shadow: 0 20px 60px rgba(24, 35, 42, .1); text-align: center; }
        .code { color: #c9233a; font-size: 12px; font-weight: 800; letter-spacing: .16em; }
        h1 { margin: 12px 0; font-size: 27px; letter-spacing: -.04em; }
        p { color: #66717a; font-size: 14px; line-height: 1.65; }
        a { display: inline-flex; margin-top: 14px; padding: 12px 18px; border-radius: 9px; background: #c9233a; color: white; font-size: 14px; font-weight: 700; text-decoration: none; }
    </style>
</head>
<body>
    <main>
        <div class="code">ERROR 419</div>
        <h1>Your session has expired</h1>
        <p>For your security, this form can no longer be submitted. {{ $isSignedIn ? 'Return to your dashboard, reload the page, then retry your action.' : 'Sign in again, then retry your action.' }}</p>
        <a href="{{ $loginRoute }}">{{ $isSignedIn ? 'Return to dashboard' : 'Return to sign in' }}</a>
    </main>
</body>
</html>
