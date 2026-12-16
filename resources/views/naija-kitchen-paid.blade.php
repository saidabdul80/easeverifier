<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>{{ $paid ? 'Payment received' : 'Checking your payment' }} - Naija Kitchen</title>
        <style>
            body { display: grid; min-height: 100vh; margin: 0; place-items: center; background: #0b5d35; color: #fff; font-family: system-ui, sans-serif; }
            main { max-width: 420px; padding: 32px 24px; text-align: center; }
            h1 { margin: 0 0 10px; font-size: 28px; line-height: 1.2; }
            p { margin: 0 0 28px; font-size: 17px; line-height: 1.5; color: #dcebe2; }
            a { display: block; padding: 16px 24px; border-radius: 14px; background: #fff; color: #0b5d35; font-size: 17px; font-weight: 700; text-decoration: none; }
        </style>
    </head>
    <body>
        <main>
            <h1>{{ $paid ? 'Payment received' : 'Checking your payment' }}</h1>
            <p>{{ $paid ? 'Thank you. Premium is ready in the Naija Kitchen app.' : 'Go back to the Naija Kitchen app. Premium opens there as soon as your payment is confirmed.' }}</p>
            <a id="back" href="intent://paid#Intent;scheme=naijakitchen;package=ng.naijakitchen.app;end">Back to Naija Kitchen</a>
        </main>
        <script>
            setTimeout(function () { location.href = document.getElementById('back').href; }, 600);
        </script>
    </body>
</html>
