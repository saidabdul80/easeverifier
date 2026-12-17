@extends('naija-kitchen.layout')

@section('title', 'Privacy policy')

@section('content')
    <h1>Privacy policy</h1>
    <p class="muted">Last updated {{ $updated }}</p>

    <p>Naija Kitchen is an Android app for Nigerian recipes, a weekly food timetable, a shopping list and "What can I cook?". It is run by {{ $publisher }} ("we"). This policy explains what the app collects, why, and the choices you have.</p>

    <h2>What stays on your phone</h2>
    <p>Your timetable, shopping lists and prices, kitchen stock, the foods you add yourself, and meal reminders are kept on your phone. We don't receive them, unless you share a timetable or shopping list (see below). Reminders are scheduled on the phone itself.</p>

    <h2>What we collect</h2>
    <ul>
        <li><b>Your Google account.</b> You sign in with Google. We receive your name, email address, profile photo link and Google account ID, and use them to create your account and sign you in.</li>
        <li><b>How you use the app.</b> When you open the app, open or cook a recipe, plan a week, make a shopping list or search "What can I cook?", we record it with the time and the app version. We use this to see which features and recipes people use, and to improve them.</li>
        <li><b>Likes and ratings</b> you give recipes, which also make up the ratings other people see.</li>
        <li><b>Feedback</b> you send from the app, with the app version.</li>
        <li><b>Things you share.</b> When you share a timetable or shopping list, its contents are kept on our server so the people you share it with can see and, with Premium, change it. If you add someone by email, we keep that address to find their account. Stopping sharing deletes the shared copy.</li>
        <li><b>Premium.</b> We keep which plan you have and until when, the codes you used, and a record of each payment (plan, amount, date and reference). Payments in the Android app are handled by Google Play, and payments in a web browser by Paystack. We never see your card or bank details.</li>
    </ul>

    <h2>Adverts</h2>
    <p>If you use the app without Premium, it can show adverts from Google AdMob. Google may collect your device's advertising ID, approximate location from your IP address, device details and how you interact with adverts, to show and measure adverts. Where the law requires it, the app asks for your consent first, and you can change your choice at any time under Advert choices in the account menu. You can also reset or delete your advertising ID in your phone's settings. Google's use of this data is described at <a href="https://policies.google.com/technologies/partner-sites">policies.google.com/technologies/partner-sites</a>.</p>

    <h2>Camera</h2>
    <p>To join a shared timetable or list you can scan a QR code. The scan is done by Google Play services on your phone. The app receives only the code, never a picture, and we don't receive any images.</p>

    <h2>Who we share data with</h2>
    <p>We don't sell your data. We use these services to run the app, and they receive only what they need:</p>
    <ul>
        <li>Google, for sign-in, Google Play payments and AdMob adverts</li>
        <li>Paystack, for payments made in a web browser</li>
        <li>our hosting provider, which stores the server data</li>
    </ul>
    <p>We may also disclose data if the law requires it.</p>

    <h2>How long we keep it, and deleting it</h2>
    <p>We keep your data while you have an account. You can delete your account at any time, in the app under Account, Delete my account, or on our <a href="{{ route('naija-kitchen.delete-account') }}">account deletion page</a>. This deletes your account, likes, ratings, feedback, usage history, sign-in sessions, timetables and lists you shared, and any Premium time and coupons you have left, straight away. We keep payment records without your name, because we must keep financial records. We also keep a one-way code made from your Google account ID next to the codes and invites you used, so they can't be used again by making a new account. It can't be turned back into your account details. Data on your phone stays there until you delete it or uninstall the app.</p>

    <h2>Security</h2>
    <p>Data travels between the app and our server encrypted over HTTPS. Sign-in sessions are stored as one-way hashes, so they can't be read back.</p>

    <h2>Children</h2>
    <p>Naija Kitchen is not meant for children under 13, and we don't knowingly collect their data. If you think a child has given us data, contact us and we'll delete it.</p>

    <h2>Your rights</h2>
    <p>You can ask to see, correct or delete the data we hold about you. To do this, or with any question about this policy, @include('naija-kitchen.contact').</p>

    <h2>Changes</h2>
    <p>If we change this policy, we'll update the date above. We'll tell you in the app if a change affects how we use your data.</p>
@endsection
