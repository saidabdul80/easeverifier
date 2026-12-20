<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Privacy policy - AshMirror</title>
        <style>
            :root { color-scheme: light; }
            * { box-sizing: border-box; }
            body { margin: 0; background: #f7f6fc; color: #1f1d2b; font: 17px/1.6 system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; }
            header { background: #5b46d6; color: #fff; }
            header b { display: block; max-width: 760px; margin: 0 auto; padding: 18px 22px; font-size: 19px; }
            main { max-width: 760px; margin: 0 auto; padding: 28px 22px 60px; }
            h1 { margin: 0 0 4px; font-size: 30px; line-height: 1.2; }
            h2 { margin: 34px 0 8px; font-size: 21px; line-height: 1.3; }
            p, li { margin: 0 0 12px; }
            ul { padding-left: 22px; }
            a { color: #5b46d6; overflow-wrap: anywhere; }
            .muted { color: #5f5c70; font-size: 15px; }
        </style>
    </head>
    <body>
        <header><b>AshMirror</b></header>
        <main>
            <h1>Privacy policy</h1>
            <p class="muted">Last updated {{ $updated }}</p>

            <p>AshMirror is an Android app that shows your phone's screen in a web browser on the same Wi-Fi network. It is run by {{ $publisher }} ("we"). This policy explains what the app does with your data and the choices you have.</p>

            <h2>Your screen and sound</h2>
            <p>AshMirror captures your screen only after you tap Start sharing and agree to Android's own question. A notification shows for as long as you are sharing, and you can stop at any time.</p>
            <ul>
                <li><b>Where it goes.</b> The picture goes straight from your phone to the devices you pair, over your local network. It does not pass through our servers. We can't see it, and neither we nor the app keep a recording.</li>
                <li><b>Who can watch.</b> Only a device that enters the pairing code shown on your phone. You can disconnect any device, or all of them, in the app.</li>
                <li><b>It is not encrypted.</b> Someone in control of your Wi-Fi network could see it, so use only networks you trust. Viewers see everything on your screen, including messages and notifications.</li>
                <li><b>Sound is optional and off by default.</b> If you turn on Share device audio, Android asks for the audio permission. AshMirror then sends the sound other apps play. It does not record from your microphone.</li>
            </ul>

            <h2>What stays on your phone</h2>
            <p>Your settings stay on your phone. The names and local network addresses of connected viewers are used only while you are sharing. You don't need an account, and we don't ask for your name, email address or phone number.</p>

            <h2>What our server receives</h2>
            <p>When you open the app, it asks our server whether to show adverts. Like any internet request, this shows our server your IP address. The app sends nothing else about you or your phone. We use the address only to answer the request and protect the server from misuse. It can be kept for a short time in the server's security logs.</p>

            <h2>Adverts</h2>
            <p>AshMirror can show adverts from Google AdMob. It doesn't show them while you are sharing your screen. Google may collect your device's advertising ID, approximate location from your IP address, device details and how you interact with adverts, to show and measure adverts and prevent fraud. Where the law requires it, the app asks for your consent first, and you can change your choice at any time under Settings, Ad choices. You can also reset or delete your advertising ID in your phone's settings. Google's use of this data is described at <a href="https://policies.google.com/technologies/partner-sites">policies.google.com/technologies/partner-sites</a>.</p>

            <h2>Who we share data with</h2>
            <p>We don't sell your data. Google receives the data described above when adverts are on, and our hosting provider runs the server that answers the app. We may also disclose data if the law requires it.</p>

            <h2>Deleting your data</h2>
            <p>Uninstalling AshMirror deletes everything it keeps on your phone. We hold no account or profile about you to delete.</p>

            <h2>Children</h2>
            <p>AshMirror is not meant for children under 13, and we don't knowingly collect their data.</p>

            <h2>Questions and changes</h2>
            <p>With any question about this policy or your data, {!! $email ? 'email <a href="mailto:'.e($email).'">'.e($email).'</a>' : "use the developer contact on AshMirror's Google Play page" !!}. If we change this policy, we'll update the date above.</p>
        </main>
    </body>
</html>
