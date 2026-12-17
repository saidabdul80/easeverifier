@extends('naija-kitchen.layout')

@section('title', 'Delete your account')

@section('content')
    <h1>Delete your Naija Kitchen account</h1>
    <p>Deleting your account removes, straight away and for good:</p>
    <ul>
        <li>your account, name, email address and profile photo link</li>
        <li>your likes, ratings, feedback and usage history</li>
        <li>timetables and shopping lists you shared, and your place in ones shared with you</li>
        <li>any Premium time and coupons you have left</li>
    </ul>
    <p>We keep payment records without your name, because we must keep financial records, and a one-way code made from your Google account ID so used codes and invites can't be used again. See the <a href="{{ route('naija-kitchen.privacy') }}">privacy policy</a> for details. Your timetable, shopping list, stock and own foods stay on your phone until you delete them or uninstall the app.</p>

    <div class="card">
        <h2 style="margin-top:0">In the app</h2>
        <p style="margin:0">Open Naija Kitchen, tap your account button at the top right, then tap <b>Delete my account</b>.</p>
    </div>

    <div class="card" id="web">
        <h2 style="margin-top:0">Here, without the app</h2>
        @if ($clientId)
            <p>Sign in with the Google account you use in Naija Kitchen. You'll be asked to confirm before anything is deleted.</p>
            <div id="gBtn"></div>
            <div id="confirm" class="hide">
                <p id="who"></p>
                <button class="btn bad" id="go" type="button">Delete my account</button>
                <button class="btn ghost" id="stop" type="button">Keep it</button>
            </div>
            <p id="done" class="hide" role="status"></p>
            <p id="err" class="err hide" role="alert"></p>
        @else
            <p style="margin:0">Deleting on the web isn't available right now. Delete your account in the app, or @include('naija-kitchen.contact').</p>
        @endif
    </div>

    <p class="muted">Need help? To reach us, @include('naija-kitchen.contact').</p>

    @if ($clientId)
        <script src="https://accounts.google.com/gsi/client" async onload="startSignIn()"></script>
        <script>
            var token = null;
            var $ = function (id) { return document.getElementById(id); };
            function show(id, text) { $(id).textContent = text || $(id).textContent; $(id).classList.remove('hide'); }
            function hide(id) { $(id).classList.add('hide'); }
            function ask(confirm) {
                hide('err');
                return fetch(@json(route('naija-kitchen.delete-account.destroy')), {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                    body: JSON.stringify({ id_token: token, confirm: confirm })
                }).then(function (r) { return r.json().then(function (body) { if (!r.ok) throw new Error(body.error || 'That didn\'t work. Try again.'); return body.data; }); });
            }
            function fail(e) { show('err', e.message || 'No internet connection. Try again.'); }
            function startSignIn() {
                google.accounts.id.initialize({ client_id: @json($clientId), callback: function (answer) {
                    token = answer.credential;
                    ask(false).then(function (d) {
                        if (!d.found) { show('done', 'There is no Naija Kitchen account for ' + d.email + ', so there is nothing to delete.'); return; }
                        $('who').textContent = 'Delete the account for ' + d.name + ' (' + d.email + ')? This can\'t be undone.';
                        hide('gBtn'); show('confirm');
                    }).catch(fail);
                } });
                google.accounts.id.renderButton($('gBtn'), { theme: 'outline', size: 'large', text: 'continue_with', shape: 'pill' });
            }
            $('go').onclick = function () {
                this.disabled = true;
                ask(true).then(function () { hide('confirm'); show('done', 'Your account was deleted.'); }).catch(function (e) { $('go').disabled = false; fail(e); });
            };
            $('stop').onclick = function () { token = null; hide('confirm'); $('gBtn').classList.remove('hide'); show('done', 'Nothing was deleted.'); };
        </script>
    @endif
@endsection
