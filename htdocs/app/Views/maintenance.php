<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Maintenance — <?php echo env('SITENAME'); ?></title>
    <style>
        :root { color-scheme: dark; font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; padding: 24px; color: #f3f4f6; background: #10131b; }
        main { width: min(100%, 560px); padding: 42px 32px; text-align: center; background: #191e2a; border: 1px solid #30394b; border-radius: 20px; box-shadow: 0 24px 70px #0005; }
        .symbol { width: 64px; height: 64px; margin: 0 auto 24px; display: grid; place-items: center; border-radius: 18px; background: #29364b; color: #9ec5ff; font-size: 30px; }
        h1 { margin: 0 0 14px; font-size: clamp(26px, 5vw, 34px); letter-spacing: -.04em; }
        p { margin: 0; color: #b7c0d0; line-height: 1.7; overflow-wrap: anywhere; }
        .status { display: inline-flex; gap: 8px; align-items: center; margin-top: 28px; padding: 8px 12px; border: 1px solid #46536b; border-radius: 999px; color: #c8d8f3; font-size: 13px; }
        .dot { width: 8px; height: 8px; border-radius: 50%; background: #e5b45b; }
        footer { margin-top: 30px; color: #758198; font-size: 12px; }
    </style>
</head>
<body>
    <main>
        <div class="symbol" aria-hidden="true">⚙</div>
        <h1>Maintenance en cours</h1>
        <p><?php echo esc($maintenanceMessage ?? env('SITENAME').' est temporairement indisponible. Nous effectuons une maintenance afin d’améliorer le service.'); ?></p>
        <div class="status"><span class="dot" aria-hidden="true"></span> Service temporairement indisponible</div>
        <footer><?php echo env('SITENAME'); ?> · Merci de réessayer ultérieurement.</footer>
    </main>
</body>
</html>
