<?php

return [
    'title' => 'Phone Numbers Linked to Your NIN: How to Check, Link and Unlink',
    'slug' => 'phone-numbers-linked-to-your-nin-check-link-and-unlink',
    'excerpt' => 'Find out which SIMs sit on your NIN, add a new line the right way, and get a number you don\'t recognise removed, with the NCC rules that apply in 2026.',
    'category' => 'Guides',
    'tags' => ['NIN', 'NIN-SIM Linkage', 'NCC', 'NIMC', 'SIM Security'],
    'meta_title' => 'Numbers Linked to Your NIN: Check, Link, Unlink',
    'meta_description' => 'How to see every SIM linked to your NIN, link an extra line, remove a number you don\'t know, and what the NCC SIM limit means in 2026.',
    'published_at' => '2026-12-27 07:30:00',
    'replaces' => [
        'how-to-check-the-phone-numbers-linked-to-your-nin-in-2026',
        'how-to-link-extra-mobile-numbers-to-your-nin-with-the-nimc-mobile-id-app',
        'code-to-check-mtn-number-linked-to-nin',
    ],
    'content' => <<<'HTML'
<h2>Quick summary</h2>
<p>Every SIM registered with your National Identification Number (NIN) is tied to you in law. If someone commits fraud with a line on your NIN, the first person investigators will look for is you. That is why checking your linked numbers now and then is a good habit, not paranoia.</p>
<ul>
<li><strong>To check:</strong> dial <strong>*996#</strong> from any of your lines and follow the NIN status menu, use your network's own NIN portal (MTN has one), or ask at your network's store.</li>
<li><strong>To link a new line:</strong> submit your NIN from that line with *996# (or *996*NIN#), or add it in the NIMC app.</li>
<li><strong>To remove a line you don't know:</strong> go to the network that owns the line with your NIN and a valid ID. Under the NCC's August 2026 business rules, networks must offer a simple delinking process for unauthorised SIMs.</li>
<li><strong>Limit:</strong> the long-standing cap is four SIMs per NIN on each network. The 2026 rules leave the exact number to the NCC, so confirm with your network.</li>
</ul>

<h2>Why this check matters more in 2026</h2>
<p>The NCC refreshed its Business Rules for the Registration of Communications Subscribers in August 2026. Three duties in that document directly help you as a NIN holder. Networks must send real-time notifications to your registered devices when a SIM is registered with your NIN. Their self-service channels must let you check NIN-SIM linkage status across all networks. And they must run a "controlled and simple" delinking process for SIMs linked to you without your permission.</p>
<p>So networks must now help you clean up your record, but you still have to look.</p>

<h2>How to see which numbers are linked to your NIN</h2>
<h3>1. USSD: *996#</h3>
<p>The NCC confirms that the 996 code works on all networks. Dial <strong>*996#</strong> from a line already on your NIN. Many guides describe a "View NIN Status" option with a sub-option to view linked numbers, with the result sent by SMS. Menu numbering differs between networks and changes over time, so read the screen instead of trusting option numbers seen online.</p>

<h3>2. The NIMC mobile app</h3>
<p>NIMC's app appears on the Apple App Store as <strong>MWS: NIMC Personal ID</strong> and has long been called the NIMC Mobile ID app. Its listing describes a linked-numbers area, dependants' profiles and a virtual NIN screen. Older guides say linked lines are managed under a "My Devices" menu. Labels have changed over the years, so look for "Devices" or "Linked numbers" after you log in. Download it only from the official Google Play or App Store listing published by NIMC. Fake NIMC apps have been reported.</p>

<h3>3. Your network's NIN portal</h3>
<p>MTN runs a free NIN Status Portal at <strong>nin.mtn.ng/nin/status</strong>, which you can also reach through mtn.ng, the myMTN app and Zigi. You enter your number, receive an OTP and see whether that line is linked. If it isn't, the portal suggests how to link it. Note that it checks one line at a time. It does not list every number on your NIN.</p>

<h3>4. Walk-in check</h3>
<p>If the USSD menu fails or you want a full picture, visit your network's official store with your NIN slip or card and a valid ID. Staff can tell you how many lines on their network carry your NIN. Repeat this for each network you use.</p>

<h2>Network channels at a glance</h2>
<table>
<thead>
<tr><th>Network</th><th>Check or link by USSD</th><th>Other channel</th><th>How sure we are</th></tr>
</thead>
<tbody>
<tr><td>MTN</td><td>*996#</td><td>NIN Status Portal: nin.mtn.ng/nin/status</td><td>Confirmed on MTN's own help page</td></tr>
<tr><td>Airtel</td><td>*996#</td><td>airtel.com.ng/nin (linking portal)</td><td>USSD confirmed by NCC; portal reported in 2024 press coverage, so confirm with Airtel</td></tr>
<tr><td>Glo</td><td>*996#; *109*NIN# to submit</td><td>SMS to 109 (reported)</td><td>*109 route reported by Glo announcements in earlier years; confirm with Glo</td></tr>
<tr><td>T2 (formerly 9mobile)</td><td>*996#</td><td>T2 stores</td><td>*996# works on all networks per NCC; 9mobile rebranded as T2 in August 2025</td></tr>
</tbody>
</table>

<h2>How to link an extra number</h2>
<ol>
<li><strong>Make sure the SIM is registered in your name.</strong> A line registered to someone else will fail or be flagged as a mismatch.</li>
<li><strong>Submit your NIN from the new line.</strong> Dial *996# and choose the option to link your NIN, or dial *996*NIN# (your 11 digits in place of "NIN"), as the NCC describes. If you've forgotten your NIN, see <a href="/blog/how-to-check-your-nin-number-every-method">every method to check your NIN</a>.</li>
<li><strong>Or use the app.</strong> Log in to the NIMC app, open the devices or linked-numbers section, add the number and enter the OTP sent to it. The line should then show as active.</li>
<li><strong>Confirm it worked.</strong> Submitting a NIN is not the same as verification. Check the status again a day or two later.</li>
<li><strong>If verification fails,</strong> it is usually a biometric or name mismatch. The 2026 rules say only the network itself (in its store or its own self-service channel) can resolve these, not a roadside agent. Fix any wrong details on your NIN first through the <a href="/blog/nimc-self-service-portal-login-details-and-corrections">NIMC self-service portal</a>.</li>
</ol>

<h2>The SIM limit, explained</h2>
<p>The NCC's 2024 business rules allowed a maximum of four SIMs per NIN on any one network. That cap did not apply to SIMs bought before 27 April 2021, or to corporate and IoT/M2M lines. The August 2026 rules no longer print a number. They say the limit is "as determined by the Commission at any given period", with the same corporate and IoT/M2M exemption. Four is still the figure networks generally apply, but ask your network if you plan to add lines. For what happens to lines that fall foul of the rules, read <a href="/blog/nin-sim-linkage-blocked-vs-barred-lines-and-sim-limit">blocked vs barred lines and the SIM limit</a>.</p>

<h2>A number you don't recognise is on your NIN</h2>
<p>Don't panic, but don't leave it either. Work through these steps:</p>
<ol>
<li><strong>Rule out your own old lines.</strong> An old SIM you stopped using may still be listed. Under the 2026 rules, a line with no revenue-generating activity for 365 days is delinked and barred, and recycled numbers must be wiped of any NIN attached.</li>
<li><strong>Write down the full number</strong> and take a screenshot of the SMS or app screen.</li>
<li><strong>Find the right network.</strong> Because of number porting, the prefix doesn't always tell you the current network. Ask any network's customer care if you're unsure.</li>
<li><strong>Visit that network's official store</strong> with your NIN and a valid ID and ask for the line to be delinked as an unauthorised registration. Get a reference number. Some guides describe a delink option inside the *996# menu. That is reported, not confirmed, so treat the store visit as the reliable route.</li>
<li><strong>Escalate if needed.</strong> If the network doesn't act, use NIMC's official support channels listed on nimc.gov.ng (NIMC added WhatsApp and live chat support in May 2026). If you think the line has been used for fraud, report it to the police and keep the report.</li>
<li><strong>Check your bank line.</strong> If any of your banking numbers looks affected, read our guide to <a href="/blog/sim-swap-fraud-and-the-cbn-ncc-number-check-portal-explained">SIM swap fraud and the CBN–NCC number check portal</a>.</li>
</ol>

<h2>Family and business lines</h2>
<p><strong>Lines you bought for your children.</strong> Many parents registered lines for children who are now adults. The 2026 rules set out a process to move such a line into the child's own name. Both people's NIN and biometrics are verified, both sign a consent form, an OTP goes to the line, and the network may ask for a sworn affidavit or police report. The same route covers a line first bought by another living family member.</p>
<p><strong>A spouse or relative using your line.</strong> While it sits on your NIN, you answer for it, so consider moving it into their name.</p>
<p><strong>Business lines.</strong> Don't put staff phones on your personal NIN. Networks have separate corporate registration processes, and the individual cap doesn't apply to corporate or IoT/M2M activations.</p>

<h2>Staying safe</h2>
<ul>
<li>Never share an OTP to help someone "link" or "verify" a line. That code is the key to the line.</li>
<li>Ignore anyone charging big fees to "clear" your NIN record.</li>
<li>When an organisation needs to check your identity, share a virtual NIN from the NIMC app instead of your raw NIN where they accept it.</li>
<li>Check your linked numbers every few months, and whenever you get an unexpected SIM registration SMS.</li>
</ul>
<p>Businesses that onboard customers can use consent-based NIN checks, such as those on EaseVerifier, so they don't have to collect slips and screenshots.</p>

<h2>Frequently asked questions</h2>
<h3>Can I see every number on my NIN from one place?</h3>
<p>Not reliably today. The *996# menu, the NIMC app and network stores each show part of the picture. The 2026 NCC rules require networks to offer cross-network status checks, so this should improve.</p>
<h3>Does MTN's NIN portal show all my linked numbers?</h3>
<p>No. It confirms whether the line you enter is linked. Check each line separately.</p>
<h3>How many lines can I have on one NIN?</h3>
<p>The long-standing figure is four per network, with corporate and IoT/M2M lines exempt. The 2026 rules let the NCC set the number, so confirm with your network.</p>
<h3>Can a roadside agent fix a NIN-SIM mismatch for me?</h3>
<p>No. Under the 2026 rules, mismatch resolution must be done by the network itself, in a store or through its own self-service channel.</p>
<h3>My old line was recycled. Is my NIN still on it?</h3>
<p>It shouldn't be. The 2026 rules require recycled numbers to be wiped of any NIN attached. If you find an old number still on your record, report it to the network.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://www.ncc.gov.ng/sites/default/files/2026-08/Business-Rules-for-the-Registration-of-Communications-Subscribers-Regulations-2026.pdf" target="_blank" rel="noopener noreferrer">NCC – Business Rules for the Registration of Communications Subscribers, August 2026</a></li>
<li><a href="https://ncc.gov.ng/sites/default/files/2024-10/Business%20Rules%20of%20the%20Registration%20of%20Communications%20Subscibers%20Regulation%202024%20.pdf" target="_blank" rel="noopener noreferrer">NCC – Business Rules for the Registration of Communications Subscribers, 2024</a></li>
<li><a href="https://ncc.gov.ng/sim-nin-linkage-faq" target="_blank" rel="noopener noreferrer">NCC – Linking Your NIN With Your Mobile Number (FAQ), updated 9 April 2026</a></li>
<li><a href="https://www.mtn.ng/helppersonal/nin-status-portal/" target="_blank" rel="noopener noreferrer">MTN Nigeria – NIN Status Portal help page</a></li>
<li><a href="https://apps.apple.com/ng/app/id1500621463?l=en-gb" target="_blank" rel="noopener noreferrer">Apple App Store – MWS: NIMC Personal ID listing</a></li>
<li><a href="https://www.legit.ng/ask-legit/guides/1698686-how-check-numbers-linked-nin-identity-safe/" target="_blank" rel="noopener noreferrer">Legit.ng – 3 March 2026</a></li>
<li><a href="https://www.thecable.ng/how-to-link-your-mobile-number-to-your-nin-as-an-airtel-customer/amp/" target="_blank" rel="noopener noreferrer">TheCable – Airtel NIN linking, February 2024</a></li>
<li><a href="https://thesun.ng/nin-update-glo-unveils-short-code-for-seamless-registration/" target="_blank" rel="noopener noreferrer">The Sun – Glo NIN short code</a></li>
<li><a href="https://www.thecable.ng/just-in-9mobile-rebrands-as-t2" target="_blank" rel="noopener noreferrer">TheCable – 9mobile rebrands as T2, August 2025</a></li>
<li><a href="https://www.thisdaylive.com/2026/05/13/nimc-unveils-whatsapp-live-chat-platforms-to-revolutionise-nin-customer-support/" target="_blank" rel="noopener noreferrer">ThisDay – 13 May 2026</a></li>
</ul>
HTML,
];
