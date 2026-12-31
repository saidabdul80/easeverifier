<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Publishes the YEIDEP grant 2027 guide (banks, eligibility, registration,
 * deadlines, payments and scams). Facts are as reported up to 31 December 2026.
 * Skipped if the slug already exists, so it is safe to re-run.
 */
return new class extends Migration
{
    private const SLUG = 'yeidep-grant-2027-banks-eligibility-how-to-register';

    public function up(): void
    {
        if (DB::table('blog_posts')->where('slug', self::SLUG)->exists()) {
            return;
        }

        $authorId = DB::table('blog_posts')->latest('id')->value('author_id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($authorId === null) {
            return; // fresh install without users
        }

        $now = now();

        DB::table('blog_posts')->insert([
            'author_id' => $authorId,
            'title' => 'YEIDEP Grant 2027: Banks, Eligibility, How to Register and What to Know',
            'slug' => self::SLUG,
            'excerpt' => 'YEIDEP registration for the N50,000 to N500,000 grant runs through 13 partner banks, not an online form. Here is who qualifies, the banks, the deadline confusion, the planned January payments and the scams to avoid.',
            'content' => trim(self::CONTENT),
            'featured_image' => '/images/blog/covers/news-1.jpg',
            'category' => 'News',
            'tags' => json_encode(['YEIDEP', 'Youth Grant', 'BVN', 'NIN', 'Scam Alert']),
            'status' => 'published',
            'published_at' => $now,
            'meta_title' => 'YEIDEP Grant 2027: Banks, Eligibility and Deadline',
            'meta_description' => 'The 13 YEIDEP partner banks, who can register, the documents you need, the January 15 vs February 15 deadline, planned January 2027 payments and scam red flags.',
            'views' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('blog_posts')->where('slug', self::SLUG)->delete();
    }

    private const CONTENT = <<<'HTML'
<h2>Quick summary</h2>
<p>YEIDEP, the Federal Government's Youth Economic Intervention and De-Radicalisation Programme, says it will pay grants of between N50,000 and N500,000 to registered young Nigerians in batches from <strong>5 January 2027</strong>. Registration is done in person through <strong>13 partner banks</strong>, not through an online form. Applicants are expected to be aged 18 to 50 and to bring their NIN, BVN and an active phone number. The registration deadline is unclear: earlier reports said 15 February 2027, but the programme's Coordinator-General later said 15 January 2027. Registering does not guarantee that you will be paid, and scammers are using the programme's name. This guide reflects what was reported up to 31 December 2026.</p>

<h2>What is YEIDEP?</h2>
<p>YEIDEP stands for the Youth Economic Intervention and De-Radicalisation Programme. Africa Check describes it as a programme launched in 2024 and run under the Federal Ministry of Youth Development. Its Coordinator-General is Comrade Kennedy Iyere, who announces most of its updates through news outlets and video messages.</p>
<p>The programme says it gives young people business grants to start or grow small enterprises. Beneficiaries are enrolled in groups called batches. Batch A applied in 2025, and the current registration drive is for Batch B.</p>
<p>Do not confuse YEIDEP with other youth schemes that have similar names. For example, the Office of the Special Assistant to the President on Youth Initiatives runs a separate site listing a programme called NIYEEDEP. That is a different programme.</p>

<h2>Timeline so far</h2>
<table>
<thead>
<tr><th>Date</th><th>What happened</th></tr>
</thead>
<tbody>
<tr><td>October 2025</td><td>YEIDEP postponed Batch A grant payments that were due to start on 20 October 2025, citing the need for a transparent and accurate process. It warned that claims of payment were fake.</td></tr>
<tr><td>April 2026</td><td>The programme disowned a social media flyer offering a N500,000 grant and farm training "through Fidelity Bank". Africa Check rated the flyer false.</td></tr>
<tr><td>July 2026</td><td>Fidelity Bank announced it was helping to enrol students into YEIDEP, starting with an exercise at Nnamdi Azikiwe University, Awka, from 1 to 3 July 2026.</td></tr>
<tr><td>18 November 2026</td><td>UBA sent SMS messages asking some account holders to collect debit cards. Reports stressed this did not mean grant payments had started.</td></tr>
<tr><td>13 December 2026</td><td>Reports quoted the Coordinator-General: payments to start on 5 January 2027 in batches, with registration open until 15 February 2027 through 13 banks.</td></tr>
<tr><td>14 December 2026</td><td>In a video message, the Coordinator-General reportedly moved the registration cut-off to 15 January 2027 and said there would be no new registration for two years afterwards.</td></tr>
</tbody>
</table>

<h2>Who can register?</h2>
<p>Based on the programme's statements as reported in the press, you should:</p>
<ul>
<li>be a Nigerian aged <strong>18 to 50</strong>;</li>
<li>have a <strong>National Identification Number (NIN)</strong>;</li>
<li>have a <strong>Bank Verification Number (BVN)</strong>;</li>
<li>have an <strong>active phone number</strong> in your name, ideally the one linked to your NIN and BVN.</li>
</ul>
<p>No official document we could find lists further conditions, such as a minimum business size or education level. If you are told about extra conditions, ask the bank to show you where they come from.</p>

<h3>Documents to take to the bank</h3>
<ul>
<li>your NIN, or your NIN slip;</li>
<li>your BVN;</li>
<li>a valid government ID, such as a voter's card, driver's licence or international passport;</li>
<li>passport photographs;</li>
<li>your phone number and residential address.</li>
</ul>
<p>Banks may ask for other documents as part of their normal account-opening checks. Make sure the name and date of birth on your NIN and BVN match before you go. Mismatches are one of the most common reasons account opening fails. Our guides on <a href="/blog/how-to-change-your-name-or-date-of-birth-on-your-bvn">correcting your BVN</a> and <a href="/blog/how-to-check-your-nin-number-every-method">checking your NIN</a> can help.</p>

<h2>The 13 participating banks</h2>
<p>These are the 13 banks named in December 2026 reports as taking part in YEIDEP registration. In his 14 December message, the Coordinator-General recommended <strong>UBA and Fidelity Bank</strong> to people who want faster account opening and activation, saying both had simplified their procedures.</p>
<p><strong>Important:</strong> there is no separate YEIDEP "application link" for most of these banks. Registration happens at a branch, through the bank's normal account-opening process. The links below are each bank's official website, so you can find your nearest branch and the bank's official customer care number. Do not use links shared on WhatsApp or Facebook.</p>
<table>
<thead>
<tr><th>Bank</th><th>Official website</th><th>Note</th></tr>
</thead>
<tbody>
<tr><td>United Bank for Africa (UBA)</td><td><a href="https://www.ubagroup.com/nigeria/" target="_blank" rel="noopener noreferrer">ubagroup.com/nigeria</a></td><td>Recommended by the Coordinator-General. UBA has a YEIDEP page on its own site, but at the time of writing it held no registration details.</td></tr>
<tr><td>Fidelity Bank</td><td><a href="https://www.fidelitybank.ng" target="_blank" rel="noopener noreferrer">fidelitybank.ng</a></td><td>Recommended by the Coordinator-General. See Fidelity's own <a href="https://www.fidelitybank.ng/fidelity-bank-partners-yeidep-to-empower-nigerian-students/" target="_blank" rel="noopener noreferrer">YEIDEP announcement</a>, which points to its account-opening portal.</td></tr>
<tr><td>Access Bank</td><td><a href="https://www.accessbankplc.com" target="_blank" rel="noopener noreferrer">accessbankplc.com</a></td><td>Register at a branch.</td></tr>
<tr><td>Alpha Morgan Bank</td><td><a href="https://www.alphamorganbank.com" target="_blank" rel="noopener noreferrer">alphamorganbank.com</a></td><td>Register at a branch.</td></tr>
<tr><td>Ecobank Nigeria</td><td><a href="https://ecobank.com/ng" target="_blank" rel="noopener noreferrer">ecobank.com/ng</a></td><td>Register at a branch.</td></tr>
<tr><td>Guaranty Trust Bank (GTBank)</td><td><a href="https://www.gtbank.com" target="_blank" rel="noopener noreferrer">gtbank.com</a></td><td>Register at a branch.</td></tr>
<tr><td>Keystone Bank</td><td><a href="https://www.keystonebankng.com" target="_blank" rel="noopener noreferrer">keystonebankng.com</a></td><td>Register at a branch.</td></tr>
<tr><td>Lotus Bank</td><td><a href="https://lotusbank.com" target="_blank" rel="noopener noreferrer">lotusbank.com</a></td><td>Non-interest bank. Register at a branch.</td></tr>
<tr><td>Signature Bank</td><td><a href="https://www.signaturebankng.com" target="_blank" rel="noopener noreferrer">signaturebankng.com</a></td><td>Register at a branch.</td></tr>
<tr><td>TAJ Bank</td><td><a href="https://tajbank.com" target="_blank" rel="noopener noreferrer">tajbank.com</a></td><td>Non-interest bank. Register at a branch.</td></tr>
<tr><td>Union Bank</td><td><a href="https://www.unionbankng.com" target="_blank" rel="noopener noreferrer">unionbankng.com</a></td><td>Register at a branch.</td></tr>
<tr><td>Wema Bank</td><td><a href="https://www.wemabank.com" target="_blank" rel="noopener noreferrer">wemabank.com</a></td><td>Register at a branch.</td></tr>
<tr><td>Zenith Bank</td><td><a href="https://www.zenithbank.com" target="_blank" rel="noopener noreferrer">zenithbank.com</a></td><td>Register at a branch.</td></tr>
</tbody>
</table>

<h2>How to register, step by step</h2>
<ol>
<li><strong>Check your NIN and BVN details match.</strong> Your name, date of birth and phone number should be the same on both.</li>
<li><strong>Choose one of the 13 banks</strong> and find its nearest branch on the bank's official website.</li>
<li><strong>Visit the branch</strong> with the documents listed above and ask for YEIDEP registration. Staff will tell you whether you need a new account or can use an existing one.</li>
<li><strong>Complete account opening or activation.</strong> Some applicants have reported that activation can take time, so go early.</li>
<li><strong>Collect your debit card</strong> if the bank issues one. Banks were told to distribute ATM cards ahead of payments.</li>
<li><strong>Keep your account active</strong> and your phone line working, so you receive alerts and codes.</li>
</ol>
<p>Registration is free. No bank official, agent or "coordinator" should ask you to pay to register, to be "shortlisted" or to "release" a grant.</p>

<h2>The deadline: 15 January or 15 February 2027?</h2>
<p>This is the biggest point of confusion. On 13 December 2026, reports quoted the Coordinator-General as saying registration, enrolment and account opening would remain open until <strong>15 February 2027</strong>. A day later, in a video message, he reportedly set the cut-off at <strong>15 January 2027</strong>, adding that there would be no new registration for two years after that.</p>
<p>At the time of writing, we had not seen a written notice from the programme or the Federal Ministry of Youth Development confirming which date stands. If you intend to register, treat <strong>15 January 2027</strong> as your deadline to be safe, and confirm with your bank branch.</p>

<h2>When will YEIDEP pay, and how much?</h2>
<p>The programme says payments will start on <strong>5 January 2027</strong> and will be made in batches into the accounts opened through the partner banks. Grants are reported to range from <strong>N50,000 to N500,000</strong>.</p>
<p>Some important cautions:</p>
<ul>
<li><strong>Registration is not approval.</strong> Opening an account, activating it or collecting an ATM card does not mean you will be paid, or that you will get the maximum amount.</li>
<li><strong>No batch timetable has been published.</strong> Reports say there is no public schedule of which banks or beneficiaries will be paid first.</li>
<li><strong>Funding has not been independently confirmed.</strong> Reports of donor funding for the January payments had not been independently verified when we wrote this.</li>
<li><strong>Dates have moved before.</strong> Batch A payments planned for October 2025 were postponed, so a further change is possible.</li>
</ul>
<p>We will update this post once payments are confirmed by the programme or the partner banks.</p>

<h2>Scam warning: how to protect yourself</h2>
<p>YEIDEP's name has been used repeatedly by fraudsters. In April 2026 the programme disowned a fake N500,000 grant flyer that used the Federal Ministry of Youth Development and Fidelity Bank logos. Fake "payment alert" screenshots have also circulated. Watch for these red flags:</p>
<ul>
<li>anyone asking for a <strong>fee</strong> to register, process, shortlist or release your grant;</li>
<li>"registration links" sent on <strong>WhatsApp, Telegram or Facebook</strong>;</li>
<li>requests for your <strong>OTP, ATM PIN, internet banking password</strong> or card details. No genuine bank or programme official will ask for these;</li>
<li>people asking you to send photos of your <strong>NIN slip, BVN or ID card</strong> in a chat;</li>
<li>screenshots of payment alerts presented as proof that "everyone is being paid";</li>
<li>so-called bank "representatives" who insist you call their personal number instead of the bank's official line;</li>
<li>a "universal USSD code" that supposedly activates your grant.</li>
</ul>
<p>If you are unsure about a message, go to the bank branch or call the customer care number on the bank's official website. Your BVN and NIN are valuable to fraudsters, so share them only with your bank at the counter or through its official app.</p>

<h2>Is YEIDEP real?</h2>
<p>YEIDEP is a real programme that has been publicly backed by the Federal Government, and some banks have publicly said they are enrolling applicants for it. Fidelity Bank, for example, has published its own announcement. However, the programme has a history of shifting dates, and much of what circulates about it online is false. The safest approach is to register only at a partner bank's branch, pay nothing to anyone, and expect payment only when your bank confirms it.</p>
<p>A website at yeidep.org is often described as the programme's site, but we could not load it to confirm what it contains. Do not enter your BVN, NIN or bank details on any website that a stranger sends you.</p>

<h2>FAQ</h2>
<h3>Can I apply for YEIDEP online?</h3>
<p>The current registration drive runs through partner bank branches. Some banks, such as Fidelity, use their own account-opening portals. Do not use third-party "application" websites.</p>
<h3>Do I need a new bank account?</h3>
<p>The registration process involves opening or activating an account with a partner bank. Ask the branch whether your existing account can be used.</p>
<h3>Can I register at more than one bank?</h3>
<p>The programme has not said that multiple registrations increase your chances. Because enrolment is tied to your BVN and NIN, duplicate registrations may simply be flagged. Register once.</p>
<h3>I registered in Batch A. Do I need to register again?</h3>
<p>The programme has not published clear guidance for Batch A applicants. Ask at a partner bank, and keep any registration details you were given.</p>
<h3>Someone says they can get me the full N500,000 for a fee. Is that real?</h3>
<p>No. Registration is free and nobody can guarantee approval or the maximum amount. Report the person to your bank.</p>
HTML;
};
