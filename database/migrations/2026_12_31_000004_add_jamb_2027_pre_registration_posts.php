<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * JAMB 2027 traffic posts:
 *  - a full guide to the free pre-registration (prereg.jamb.gov.ng);
 *  - a guide to the real JAMB portals and fake-site scams;
 *  - an update to the existing 2027 UTME registration post: the official
 *    closing date from jamb.gov.ng, the profile-code SMS format, accredited
 *    centres and links to the two new guides.
 * Facts as published by JAMB and reported up to 31 December 2026.
 */
return new class extends Migration
{
    private const EXISTING_SLUG = 'jamb-2027-utme-registration-dates-fees-profile-code';

    public function up(): void
    {
        $authorId = DB::table('blog_posts')->latest('id')->value('author_id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($authorId !== null) {
            foreach ($this->posts() as $post) {
                if (DB::table('blog_posts')->where('slug', $post['slug'])->exists()) {
                    continue;
                }

                $now = now();
                DB::table('blog_posts')->insert([
                    'author_id' => $authorId,
                    'title' => $post['title'],
                    'slug' => $post['slug'],
                    'excerpt' => $post['excerpt'],
                    'content' => trim($post['content']),
                    'featured_image' => $post['cover'],
                    'category' => $post['category'],
                    'tags' => json_encode($post['tags']),
                    'status' => 'published',
                    'published_at' => $now,
                    'meta_title' => $post['meta_title'],
                    'meta_description' => $post['meta_description'],
                    'views' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $this->updateExisting(fn (string $old, string $new) => [$old, $new]);
    }

    public function down(): void
    {
        DB::table('blog_posts')->whereIn('slug', array_column($this->posts(), 'slug'))->delete();

        $this->updateExisting(fn (string $old, string $new) => [$new, $old]);
    }

    /** Applies (or, reversed, undoes) the edits to the existing JAMB 2027 post. Edits whose text is not found are skipped. */
    private function updateExisting(callable $direction): void
    {
        $row = DB::table('blog_posts')->where('slug', self::EXISTING_SLUG)->first(['id', 'content']);

        if ($row === null) {
            return;
        }

        $content = $row->content;
        foreach ($this->existingEdits() as [$old, $new]) {
            [$from, $to] = $direction($old, $new);
            if (str_contains($content, $from) && ! str_contains($content, $to)) {
                $content = str_replace($from, $to, $content);
            }
        }

        if ($content !== $row->content) {
            DB::table('blog_posts')->where('id', $row->id)->update(['content' => $content, 'updated_at' => now()]);
        }
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function existingEdits(): array
    {
        return [
            [
                '<li>JAMB opened registration for the 2027 UTME on 7 December 2026. Reports put the end of registration at 17 January 2027, but at least one timetable site says 15 January, so plan around the earlier date.</li>',
                '<li>JAMB opened registration for the 2027 UTME on 7 December 2026. JAMB\'s own website gives the registration window as <strong>3 December 2026 to 15 January 2027, 6pm WAT</strong>.</li>',
            ],
            [
                '<li><strong>Registration at CBT centres:</strong> 7 December 2026 to 17 January 2027 (as reported by Legit.ng)</li>',
                '<li><strong>Registration window:</strong> 3 December 2026 to 15 January 2027, 6pm WAT (as shown on jamb.gov.ng)</li>',
            ],
            [
                '<p><strong>A note on the closing date:</strong> sources do not agree. Legit.ng reports that registration ends on 17 January 2027, while a timetable published by Myschoolgist gives 15 January. The likely reason is that 15 January is the last day to buy the e-PIN, and you cannot register without one. Our advice is simple: treat 15 January as your real deadline and confirm on jamb.gov.ng.</p>',
                '<p><strong>Update on the closing date:</strong> some news reports gave 17 January 2027, but JAMB\'s official website shows the registration window closing on <strong>15 January 2027 at 6pm WAT</strong>. Treat that as the deadline.</p>',
            ],
            [
                '<p>Send an SMS containing your NIN to 55019 or 66019.',
                '<p>Send an SMS in the format <strong>NIN 12345678901</strong> (the word NIN, a space, then your 11-digit NIN) to 55019 or 66019.',
            ],
            [
                'JAMB has warned candidates not to pay cybercafés or middlemen for this step, because it is free.</p>',
                'JAMB has warned candidates not to pay cybercafés or middlemen for this step, because it is free. Our <a href="/blog/jamb-2027-pre-registration-how-to-do-it-free-on-your-phone">step-by-step pre-registration guide</a> walks through it.</p>',
            ],
            [
                '<p>Go to a JAMB-accredited centre with your profile code, e-PIN and supporting documents for biometric capture and final registration. Check every detail on your printout before you leave.</p>',
                '<p>Go to a JAMB-accredited centre with your profile code, e-PIN and supporting documents for biometric capture and final registration. Check every detail on your printout before you leave.</p>'
                ."\n".'<p>You can find accredited centres on JAMB\'s list at centres.jamb.gov.ng. JAMB said 990 centres were approved after its November 2026 screening, and that any centre without live CCTV will be delisted. Only use web addresses that end in .jamb.gov.ng: see <a href="/blog/real-jamb-portal-how-to-avoid-fake-jamb-websites">how to spot a fake JAMB portal</a>.</p>',
            ],
            [
                '<li><strong>UTME:</strong> 15 to 25 March 2027</li>',
                '<li><strong>UTME:</strong> 15 to 26 March 2027 (as shown on jamb.gov.ng)</li>',
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function posts(): array
    {
        return [
            [
                'title' => 'JAMB 2027 Pre-Registration: How to Do It Free on Your Phone',
                'slug' => 'jamb-2027-pre-registration-how-to-do-it-free-on-your-phone',
                'excerpt' => 'JAMB\'s 2027 pre-registration lets you fill in most of your UTME details at home, free, then spend under 10 minutes at the CBT centre. Here is how it works, step by step, and how to fix common problems.',
                'category' => 'Guides',
                'cover' => '/images/blog/covers/education-1.jpg',
                'tags' => ['JAMB', 'UTME 2027', 'Pre-registration', 'NIN', 'Profile Code'],
                'meta_title' => 'JAMB 2027 Pre-Registration: Free Step-by-Step Guide',
                'meta_description' => 'How to do JAMB 2027 pre-registration free on your phone at prereg.jamb.gov.ng: profile code, NIN details, steps, common errors and the 15 January deadline.',
                'content' => self::PRE_REGISTRATION,
            ],
            [
                'title' => 'Which Is the Real JAMB Portal? How to Avoid Fake JAMB Websites',
                'slug' => 'real-jamb-portal-how-to-avoid-fake-jamb-websites',
                'excerpt' => 'Fake JAMB sites charge for free services, sell "slip printing" and steal candidates\' details. Here are JAMB\'s real web addresses, the scams to watch for and what to do if you have been caught.',
                'category' => 'Security',
                'cover' => '/images/blog/covers/security-2.jpg',
                'tags' => ['JAMB', 'UTME 2027', 'Scam Alert', 'Fake Websites'],
                'meta_title' => 'Real JAMB Portal: How to Spot Fake JAMB Websites',
                'meta_description' => 'The official JAMB web addresses for registration, pre-registration, results and CAPS, the fake-site scams targeting UTME candidates, and how to stay safe.',
                'content' => self::FAKE_PORTALS,
            ],
        ];
    }

    private const PRE_REGISTRATION = <<<'HTML'
<h2>Quick summary</h2>
<p>JAMB's pre-registration lets 2027 UTME candidates fill in most of their registration details at home, on a phone or computer, free of charge. You start at <strong>prereg.jamb.gov.ng</strong> with your NIN and a profile code. JAMB pulls your personal details from your NIMC record, and you then visit an accredited CBT centre only to capture your fingerprints and finish. JAMB says this takes under 10 minutes at the centre. Pre-registration is optional, and JAMB has warned candidates not to pay anyone for it. Registration closes on <strong>15 January 2027 at 6pm WAT</strong>.</p>

<h2>What pre-registration is, and what it is not</h2>
<ul>
<li><strong>It is free.</strong> JAMB's Registrar, Prof. Segun Aina, described it as "completely free, simple to use" and said it does not require a cybercafé or intermediary.</li>
<li><strong>It is optional.</strong> If you cannot use it, you can still create your profile and register the usual way at a JAMB-approved CBT centre.</li>
<li><strong>It does not replace the CBT centre.</strong> You must still go to an accredited centre for biometric capture and to complete your registration.</li>
<li><strong>It is not a separate exam or fee.</strong> It is simply a faster way to enter your details before you get to the centre.</li>
</ul>

<h2>Before you start</h2>
<ul>
<li><strong>Your NIN details must be right.</strong> JAMB uses your NIMC record to pre-fill your name, date of birth and other biodata. If anything is wrong, correct it with NIMC first. Our <a href="/blog/nimc-self-service-portal-login-details-and-corrections">NIMC self-service portal guide</a> explains how.</li>
<li><strong>Use a phone line you will keep.</strong> JAMB says the line used to get your profile code cannot be changed later, and the SMS must come from a line that has not been used on the JAMB portal before.</li>
<li><strong>Have your O'level results ready.</strong> You may be asked to provide your WAEC, NECO or NABTEB details.</li>
<li><strong>Know your choices.</strong> Decide your preferred institutions, course and UTME subject combination before you begin.</li>
<li><strong>Have an email address</strong> you can access.</li>
</ul>

<h2>Step by step: JAMB 2027 pre-registration</h2>
<ol>
<li><strong>Get your profile code.</strong> Send an SMS in the format <strong>NIN 12345678901</strong> (the word NIN, a space, then your 11-digit NIN) to <strong>55019</strong> or <strong>66019</strong>. You will receive your profile code by SMS. The pre-registration site also has a "get your profile code" link if you do not have one.</li>
<li><strong>Open the official site.</strong> Type <strong>prereg.jamb.gov.ng</strong> into your browser yourself. Do not follow links sent on WhatsApp or social media. JAMB's homepage also refers to a pre-registration app, but the web address above is the one JAMB links to.</li>
<li><strong>Register.</strong> Choose your candidate type (UTME), enter your NIN and profile code, and create your account.</li>
<li><strong>Check your NIMC details.</strong> Your biodata will be pre-filled from NIMC. Read it carefully. If it is wrong, stop and correct your NIN record first.</li>
<li><strong>Complete the remaining sections.</strong> Fill in your O'level details, subject combination and choices of institution and course, then save.</li>
<li><strong>Buy your e-PIN</strong> through JAMB's approved channels. Never pay into a personal account.</li>
<li><strong>Visit an accredited CBT centre</strong> before 15 January 2027 for biometric capture and to finish registration. Check your registration printout before you leave.</li>
</ol>

<h2>Common problems and fixes</h2>
<h3>My profile code SMS did not work</h3>
<p>Check that you used the right format (NIN, a space, then the 11 digits), that the line has airtime, and that the line has not been used on the JAMB portal before. Try the other shortcode (55019 or 66019) if one fails.</p>
<h3>My name or date of birth is wrong on the pre-filled form</h3>
<p>The details come from NIMC, so JAMB cannot change them for you. Correct your NIN record first, then continue. If your JAMB and NIN records were already mismatched from a previous attempt, see our guide to <a href="/blog/jamb-nin-alignment-service-fix-nin-and-jamb-mismatches">JAMB's NIN alignment service</a>.</p>
<h3>I used the wrong phone number</h3>
<p>JAMB says a number used to generate a profile code cannot be changed. Contact JAMB through its support portal at support.jamb.gov.ng before you go further.</p>
<h3>The site is slow or not loading</h3>
<p>Traffic is heavy close to deadlines. Try at a quieter time, such as early morning. Do not switch to an unofficial site that claims to do the same thing.</p>

<h2>Do not pay anyone for pre-registration</h2>
<p>When registration opened on 7 December 2026, JAMB's spokesperson, Dr Fabian Benjamin, said: "No intermediary is required, and no payment is due to anyone." JAMB's website repeats that candidates should not pay anyone or any cybercafé to complete their pre-registration. Reports said some cybercafés had been charging high fees and telling candidates they would make mistakes on their own. If someone asks you to pay for pre-registration, refuse.</p>

<h2>Choosing a CBT centre</h2>
<p>JAMB said it approved 990 CBT centres after screening more than 1,058 in November 2026, and that any approved centre without working live CCTV will be delisted. JAMB's list of accredited centres is at centres.jamb.gov.ng. Pick a centre on that list, and go early in the day if you can.</p>

<h2>Key dates</h2>
<table>
<thead>
<tr><th>What</th><th>Date</th></tr>
</thead>
<tbody>
<tr><td>Sale of application documents began</td><td>3 December 2026</td></tr>
<tr><td>Registration opened</td><td>7 December 2026</td></tr>
<tr><td>Registration closes</td><td>15 January 2027, 6pm WAT</td></tr>
<tr><td>Mock exam</td><td>20 February 2027 (as reported)</td></tr>
<tr><td>UTME</td><td>15 to 26 March 2027 (as shown on jamb.gov.ng)</td></tr>
</tbody>
</table>
<p>For fees and the full registration process, see our main guide: <a href="/blog/jamb-2027-utme-registration-dates-fees-profile-code">JAMB 2027 UTME registration: dates, fees and NIN profile code</a>.</p>

<h2>FAQ</h2>
<h3>Is JAMB pre-registration compulsory?</h3>
<p>No. It is optional. It saves time at the CBT centre, but you can register the normal way instead.</p>
<h3>Can I do pre-registration on my phone?</h3>
<p>Yes. JAMB designed it to be completed on a mobile phone at home.</p>
<h3>Do I still need to go to a CBT centre?</h3>
<p>Yes. You must go to an accredited centre for biometric capture and to complete your registration.</p>
<h3>What is the JAMB pre-registration portal?</h3>
<p>The official address is prereg.jamb.gov.ng. Any other address offering JAMB pre-registration is not run by JAMB.</p>
<h3>What happens if I miss 15 January?</h3>
<p>Registration closes at 6pm WAT on 15 January 2027. Do not wait for an extension, because one is not guaranteed.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://www.jamb.gov.ng" target="_blank" rel="noopener noreferrer">JAMB – official website (registration window, pre-registration notice, FAQ)</a></li>
<li><a href="https://prereg.jamb.gov.ng" target="_blank" rel="noopener noreferrer">JAMB – pre-registration service</a></li>
<li><a href="https://www.legit.ng/education/1745304-jamb-warns-2027-utme-candidates-paying-free-pre-registration/" target="_blank" rel="noopener noreferrer">Legit.ng – 7 Dec 2026</a></li>
<li><a href="https://thewhistler.ng/dont-pay-for-pre-registration-jamb-warns-2027-utme-candidates/" target="_blank" rel="noopener noreferrer">The Whistler – 7 Dec 2026</a></li>
<li><a href="https://www.vanguardngr.com/2026/12/jamb-warns-2027-utme-candidates-against-paying-for-pre-registration/" target="_blank" rel="noopener noreferrer">Vanguard – Dec 2026</a></li>
</ul>
HTML;

    private const FAKE_PORTALS = <<<'HTML'
<h2>Quick summary</h2>
<p>JAMB's real websites all end in <strong>.jamb.gov.ng</strong>, starting with www.jamb.gov.ng. Every year, fake sites copy JAMB's name and logo to charge candidates for free services, sell "slip printing" or "score upgrades", and collect personal details. JAMB and the police have warned that any website other than JAMB's own offering services such as UTME slip printing is fake. This guide lists JAMB's official addresses, the scams to watch for and what to do if you are caught.</p>

<h2>JAMB's official web addresses</h2>
<p>These are the JAMB services linked from the official homepage at www.jamb.gov.ng:</p>
<table>
<thead>
<tr><th>Service</th><th>Official address</th></tr>
</thead>
<tbody>
<tr><td>Main website and announcements</td><td>www.jamb.gov.ng</td></tr>
<tr><td>2027 pre-registration</td><td>prereg.jamb.gov.ng</td></tr>
<tr><td>e-Facility: registration, results, slip printing, admission status</td><td>efacility.jamb.gov.ng</td></tr>
<tr><td>CAPS (Central Admissions Processing System)</td><td>caps.jamb.gov.ng</td></tr>
<tr><td>Accredited CBT centres list</td><td>centres.jamb.gov.ng</td></tr>
<tr><td>Support tickets and complaints</td><td>support.jamb.gov.ng</td></tr>
</tbody>
</table>
<p>JAMB's official social media accounts are <strong>@JAMBHQ</strong> on X and <strong>@jamb_hq</strong> on Instagram and TikTok, as listed on its website.</p>

<h2>How to tell a real JAMB link from a fake one</h2>
<ol>
<li><strong>Look at the end of the address.</strong> A real JAMB address ends in <strong>jamb.gov.ng</strong>, followed only by a slash or nothing. "efacility.jamb.gov.ng" is real.</li>
<li><strong>Watch for tricks.</strong> Addresses that put extra words around "jamb", use .com, .org or .com.ng, or place jamb.gov.ng in the middle of a longer address (for example, jamb.gov.ng.example.com) are not JAMB's.</li>
<li><strong>Type the address yourself.</strong> Do not click links sent on WhatsApp, Telegram, Facebook or by SMS from unknown numbers.</li>
<li><strong>Check what it asks for.</strong> JAMB will never ask you to pay into a personal bank account, send money by transfer to "process" anything, or share a bank PIN or OTP.</li>
</ol>

<h2>Common JAMB scams to watch for</h2>
<h3>Paying for free pre-registration</h3>
<p>JAMB's 2027 pre-registration is free. JAMB has warned candidates not to pay cybercafés, agents or "consultants" for it, and said no payment is due to anyone.</p>
<h3>Fake slip-printing websites</h3>
<p>In July 2026, JAMB and the police warned UTME candidates that any website other than JAMB's official site offering UTME slip printing is fake and designed to defraud candidates. Print your slip only from JAMB's own e-Facility.</p>
<h3>Fake "reschedule" or "missed exam" fees</h3>
<p>In 2025, JAMB disowned a website that demanded ₦15,700 from candidates who missed the UTME, claiming it would reschedule their exam. Rescheduling decisions are announced by JAMB itself.</p>
<h3>Cloned SMS messages</h3>
<p>In April 2025, JAMB raised the alarm after scammers sent messages made to look like they came from its official SMS sender name. Treat any message asking for payment or personal details as suspicious, even if the sender looks official.</p>
<h3>"Score upgrades", "expo" and guaranteed admission</h3>
<p>Sites and social media accounts that promise to raise your score, sell exam questions or guarantee admission are scams. JAMB results come only from JAMB's systems, and admission is handled through CAPS.</p>
<h3>Fake result slips and impostors</h3>
<p>Fake result slips and people posing as JAMB officials circulate every UTME season, sometimes using doctored photos and forged IDs. Check your result only through JAMB's official channels.</p>

<h2>Protect your details</h2>
<ul>
<li>Keep your profile code, registration number, e-PIN and email password private.</li>
<li>Never share your bank card PIN, OTP or internet banking password with anyone claiming to help with JAMB.</li>
<li>Check that your NIN details are correct yourself, through NIMC, rather than giving your NIN to strangers.</li>
<li>Use only accredited CBT centres from JAMB's list for anything that needs a centre.</li>
</ul>

<h2>If you think you have been scammed</h2>
<ol>
<li><strong>Stop paying.</strong> Scammers often ask for a second or third payment.</li>
<li><strong>Report it to JAMB</strong> through support.jamb.gov.ng or the contact details on www.jamb.gov.ng.</li>
<li><strong>Call your bank</strong> immediately if you paid by transfer or card, and ask about blocking the transaction.</li>
<li><strong>Report to the police</strong>, and keep screenshots of the website, messages and payment details.</li>
<li><strong>Change your passwords</strong> if you entered your email or JAMB login on the fake site.</li>
</ol>

<h2>FAQ</h2>
<h3>What is the official JAMB portal?</h3>
<p>JAMB's main website is www.jamb.gov.ng. Registration, results and slip printing are on efacility.jamb.gov.ng, and 2027 pre-registration is on prereg.jamb.gov.ng.</p>
<h3>Is there a JAMB portal ending in .com or .org?</h3>
<p>No. JAMB's official addresses end in jamb.gov.ng. Sites ending in .com, .org or .com.ng are not run by JAMB.</p>
<h3>Can a cybercafé register me for JAMB?</h3>
<p>Final registration takes place at JAMB-accredited CBT centres. Pre-registration you can do yourself, free. Do not pay a cybercafé for it.</p>
<h3>How do I contact JAMB?</h3>
<p>Use the support portal at support.jamb.gov.ng, or the email address and phone numbers listed on www.jamb.gov.ng.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://www.jamb.gov.ng" target="_blank" rel="noopener noreferrer">JAMB – official website (service links, contacts, pre-registration notice)</a></li>
<li><a href="https://gazettengr.com/police-jamb-warn-utme-candidates-against-fake-websites/" target="_blank" rel="noopener noreferrer">Gazette – Police, JAMB warn candidates against fake websites (Jul 2026)</a></li>
<li><a href="https://www.legit.ng/education/1652904-jamb-breaks-silence-scammers-demand-n15700-candidates-reschedule-2025-utme" target="_blank" rel="noopener noreferrer">Legit.ng – JAMB disowns ₦15,700 reschedule site (2025)</a></li>
<li><a href="https://nairametrics.com/2025/04/16/utme-2025-jamb-raises-alarm-as-scammers-clone-official-messaging-sort-code" target="_blank" rel="noopener noreferrer">Nairametrics – Scammers clone JAMB messaging code (Apr 2025)</a></li>
<li><a href="https://thewhistler.ng/dont-pay-for-pre-registration-jamb-warns-2027-utme-candidates/" target="_blank" rel="noopener noreferrer">The Whistler – Don't pay for pre-registration (Dec 2026)</a></li>
</ul>
HTML;
};
