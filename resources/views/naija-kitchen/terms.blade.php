@extends('naija-kitchen.layout')

@section('title', 'Terms of use')

@section('content')
    <h1>Terms of use</h1>
    <p class="muted">Last updated {{ $updated }}</p>

    <p>These terms apply when you use the Naija Kitchen app, run by {{ $publisher }}. By using the app you agree to them.</p>

    <h2>Your account</h2>
    <p>You need a Google account to use Naija Kitchen. Keep your phone and Google account secure; you are responsible for what happens in your account. You can delete it at any time on the <a href="{{ route('naija-kitchen.delete-account') }}">account deletion page</a>.</p>

    <h2>Recipes and advice</h2>
    <p>Recipes, timings and amounts are a guide. Check ingredients for allergies and food you can't eat, cook food through, and use your own judgement. We aren't responsible for the results of cooking from the app.</p>

    <h2>Premium</h2>
    <ul>
        <li>Premium opens the food timetable, shopping list and "What can I cook?", and removes adverts.</li>
        <li>Each purchase pays for one period, such as a month or a year, shown with its price before you pay. It never renews by itself.</li>
        <li>New time starts after any Premium you already have.</li>
        <li>In the Android app you pay through Google Play, and refunds follow Google Play's refund policy. Payments made in a web browser go through Paystack; for help with those, contact us.</li>
        <li>Codes for free days or money off have the conditions shown with them and can be switched off if misused.</li>
    </ul>

    <h2>Sharing</h2>
    <p>Only share a timetable or shopping list with people you choose. Anyone you share with can see it, and people with Premium can change it. You can stop sharing or remove someone at any time.</p>

    <h2>Fair use</h2>
    <p>Don't misuse the app or its server, try to get around Premium, or copy the app's content in bulk. We may suspend accounts that do.</p>

    <h2>Changes and availability</h2>
    <p>We may change or stop features, and update these terms. We'll update the date above, and tell you in the app about important changes.</p>

    <h2>Contact</h2>
    <p>For any question, @include('naija-kitchen.contact').</p>
@endsection
