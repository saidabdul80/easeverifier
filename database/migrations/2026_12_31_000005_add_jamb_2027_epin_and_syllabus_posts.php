<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * JAMB 2027 posts for e-PIN / form searches and syllabus / brochure searches.
 * Facts as published by JAMB and reported up to 31 December 2026.
 * Posts whose slug already exists are skipped.
 */
return new class extends Migration
{
    public function up(): void
    {
        $authorId = DB::table('blog_posts')->latest('id')->value('author_id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($authorId === null) {
            return; // fresh install without users
        }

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

    public function down(): void
    {
        DB::table('blog_posts')->whereIn('slug', array_column($this->posts(), 'slug'))->delete();
    }

    /** @return array<int, array<string, mixed>> */
    private function posts(): array
    {
        return [
            [
                'title' => 'JAMB 2027 e-PIN (Form): Price, How to Buy and How to Retrieve It',
                'slug' => 'jamb-2027-epin-form-price-how-to-buy-and-retrieve',
                'excerpt' => 'The JAMB 2027 form, or e-PIN, costs ₦7,200 for the UTME without mock. Here is how to buy it on JAMB\'s e-Facility with your profile code, how to retrieve a lost PIN, and how to avoid fake vendors before the 15 January deadline.',
                'category' => 'Guides',
                'cover' => '/images/blog/covers/education-2.jpg',
                'tags' => ['JAMB', 'UTME 2027', 'e-PIN', 'JAMB Form'],
                'meta_title' => 'JAMB 2027 e-PIN: Price, How to Buy and Retrieve',
                'meta_description' => 'JAMB 2027 form price, how to buy the UTME e-PIN on efacility.jamb.gov.ng with your profile code, how to retrieve a lost PIN, and the 15 January deadline.',
                'content' => self::EPIN,
            ],
            [
                'title' => 'JAMB 2027 Syllabus and Brochure: Where to Get the Official Versions',
                'slug' => 'jamb-2027-syllabus-and-brochure-official-download',
                'excerpt' => 'You do not need to pay for the JAMB syllabus or brochure. Here is where JAMB publishes them, how to check your course\'s subject combination and O\'level requirements, and how to plan your study before the March UTME.',
                'category' => 'Education',
                'cover' => '/images/blog/covers/education-3.jpg',
                'tags' => ['JAMB', 'UTME 2027', 'Syllabus', 'Brochure', 'Subject Combination'],
                'meta_title' => 'JAMB 2027 Syllabus and Brochure: Official Download',
                'meta_description' => 'Where to download the official JAMB syllabus and brochure free, how to check subject combinations and entry requirements, and study tips for UTME 2027.',
                'content' => self::SYLLABUS,
            ],
        ];
    }

    private const EPIN = <<<'HTML'
<h2>Quick summary</h2>
<p>The "JAMB form" for 2027 is really an e-PIN, a registration PIN you buy before you register at a CBT centre. Reported prices are <strong>₦7,200</strong> for the UTME without the mock exam and <strong>₦8,700</strong> with the mock, but the window to choose the mock closed on 20 December 2026. You need a profile code first, and you buy the PIN through JAMB's e-Facility at <strong>efacility.jamb.gov.ng</strong>. Registration closes on <strong>15 January 2027 at 6pm WAT</strong>, so buy your PIN well before then.</p>

<h2>How much is the JAMB 2027 form?</h2>
<table>
<thead>
<tr><th>Item</th><th>Reported cost</th></tr>
</thead>
<tbody>
<tr><td>UTME without mock</td><td>₦7,200</td></tr>
<tr><td>UTME with mock (opt-in closed 20 December 2026)</td><td>₦8,700</td></tr>
<tr><td>NCE/ND agriculture, non-technological category</td><td>₦4,200</td></tr>
<tr><td>Profile code SMS</td><td>₦100</td></tr>
</tbody>
</table>
<p>These are the figures carried in news reports of JAMB's announcement. JAMB's own pages do not list a price, so the amount shown when you pay on the official site is the one that counts. If anyone asks you for more than this, ask exactly what the extra money is for. Pre-registration itself is free.</p>

<h2>Before you buy: get your profile code</h2>
<p>You cannot buy the e-PIN without a 10-character profile code. To get one, send an SMS in the format <strong>NIN 12345678901</strong> (the word NIN, a space, then your 11-digit NIN) to <strong>55019</strong> or <strong>66019</strong>. Use a phone line you own and will keep: JAMB says the number used to create a profile code cannot be changed, and the e-PIN and other messages will go to it.</p>

<h2>How to buy the JAMB 2027 e-PIN</h2>
<ol>
<li><strong>Go to JAMB's e-Facility.</strong> Type <strong>efacility.jamb.gov.ng</strong> into your browser and open the "Buy UTME / DE registration PIN" option. It leads to JAMB's "Buy or retrieve your registration PIN" page.</li>
<li><strong>Enter your profile code</strong> and choose <strong>Procure PIN</strong>.</li>
<li><strong>Pick the right category,</strong> UTME or Direct Entry, and check the amount.</li>
<li><strong>Pay through the payment options the JAMB page offers.</strong> News reports say approved channels include banks, mobile money operators and payment partners. JAMB has said there are no cash payments, so do not hand cash to anyone.</li>
<li><strong>Save your payment reference.</strong> Your e-PIN is sent to the phone number linked to your profile code. Keep the reference or receipt until your registration is complete.</li>
<li><strong>Take your e-PIN and profile code to an accredited CBT centre</strong> to complete registration. If you pre-registered at home, this should take only a few minutes. See our <a href="/blog/jamb-2027-pre-registration-how-to-do-it-free-on-your-phone">pre-registration guide</a>.</li>
</ol>

<h2>Lost your PIN, or paid and got nothing?</h2>
<ul>
<li><strong>Lost or deleted the SMS:</strong> on the same e-Facility page, enter your profile code and choose <strong>Retrieve PIN</strong>.</li>
<li><strong>Paid but the PIN did not arrive:</strong> use the "Check your payment status" link on that page, which asks for your transaction ID or reference. Wait a little before paying again, because a second payment is unlikely to be refunded.</li>
<li><strong>Still stuck:</strong> raise a ticket with JAMB at support.jamb.gov.ng and include your profile code and payment reference.</li>
</ul>

<h2>Avoid fake e-PIN sellers</h2>
<ul>
<li>Do not buy e-PINs from people on WhatsApp, Telegram, Facebook or TikTok, or from roadside vendors.</li>
<li>JAMB's web addresses end in <strong>jamb.gov.ng</strong>. See <a href="/blog/real-jamb-portal-how-to-avoid-fake-jamb-websites">how to spot a fake JAMB portal</a>.</li>
<li>Never share your bank card PIN, OTP or internet banking password with anyone "helping" you buy a PIN.</li>
<li>Choose your category carefully before paying. Reports say e-PIN payments are not refunded.</li>
</ul>

<h2>Key dates</h2>
<ul>
<li><strong>Sales began:</strong> 3 December 2026</li>
<li><strong>Mock opt-in closed:</strong> 20 December 2026</li>
<li><strong>Registration closes:</strong> 15 January 2027, 6pm WAT (per jamb.gov.ng)</li>
<li><strong>UTME:</strong> 15 to 26 March 2027 (per jamb.gov.ng)</li>
</ul>
<p>For the full registration process, see <a href="/blog/jamb-2027-utme-registration-dates-fees-profile-code">JAMB 2027 UTME registration: dates, fees and NIN profile code</a>.</p>

<h2>FAQ</h2>
<h3>Is the JAMB form the same as the e-PIN?</h3>
<p>Yes. People still call it "buying the JAMB form", but what you buy is an e-PIN that lets you register.</p>
<h3>Can I still buy the e-PIN with mock?</h3>
<p>The mock opt-in window closed on 20 December 2026, so new registrations are for the UTME without the mock.</p>
<h3>Can someone else buy the e-PIN for me?</h3>
<p>Someone can pay on your behalf, but the PIN is tied to your profile code and sent to your phone number. Never give your profile code to a stranger.</p>
<h3>When does JAMB e-PIN sale end?</h3>
<p>JAMB's website shows registration closing at 6pm WAT on 15 January 2027. Buy your PIN before then.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://efacility.jamb.gov.ng/BuyPIN" target="_blank" rel="noopener noreferrer">JAMB e-Facility – Buy or retrieve your registration PIN</a></li>
<li><a href="https://www.jamb.gov.ng" target="_blank" rel="noopener noreferrer">JAMB – official website (registration window, UTME dates, profile code FAQ)</a></li>
<li><a href="https://www.legit.ng/education/1745347-how-register-2027-utme-jamb-begins-registration/" target="_blank" rel="noopener noreferrer">Legit.ng – 7 Dec 2026 (fees)</a></li>
<li><a href="https://dtwtutorials.com/jamb-begins-sales-of-2027-utme-epin-prices-channels-guide/" target="_blank" rel="noopener noreferrer">DTW Tutorials – 2027 e-PIN prices and channels</a></li>
</ul>
HTML;

    private const SYLLABUS = <<<'HTML'
<h2>Quick summary</h2>
<p>JAMB publishes the UTME syllabus and the brochure free on its own website. The <strong>syllabus</strong> tells you what topics each subject covers. The <strong>brochure</strong> tells you which subjects and O'level results each course needs at each institution. You can get both from <strong>www.jamb.gov.ng</strong> and JAMB's Integrated Brochure and Syllabus System (IBASS) at <strong>ibass.jamb.gov.ng</strong>. We found no official JAMB announcement of a new syllabus for 2027, so treat any "new 2027 syllabus" shared on social media with caution until you check it against JAMB's own copy. The UTME holds from <strong>15 to 26 March 2027</strong>.</p>

<h2>Where to get the official versions</h2>
<table>
<thead>
<tr><th>What</th><th>Where JAMB publishes it</th></tr>
</thead>
<tbody>
<tr><td>UTME syllabus (all subjects)</td><td>jamb.gov.ng, under "UTME Syllabus"</td></tr>
<tr><td>JAMB brochure (courses and requirements)</td><td>jamb.gov.ng, under "JAMB Brochure"</td></tr>
<tr><td>Subject combinations</td><td>jamb.gov.ng, under "Subject Combinations"</td></tr>
<tr><td>Entry requirements</td><td>jamb.gov.ng, under "Entry Requirements"</td></tr>
<tr><td>Brochure and syllabus search</td><td>ibass.jamb.gov.ng (IBASS)</td></tr>
</tbody>
</table>
<p>All of these are free. You do not need to pay a website, app or WhatsApp group for the syllabus or brochure. Third-party copies may be old or edited.</p>

<h2>Syllabus vs brochure: what each one is for</h2>
<h3>The syllabus</h3>
<p>The syllabus lists the topics, objectives and recommended texts for each UTME subject, such as English, Mathematics, Physics, Biology, Economics, Government, Literature in English or Commerce. JAMB sets its questions from it, so it is the best guide to what to study and what you can skip.</p>
<h3>The brochure</h3>
<p>The brochure lists each course at each institution, with:</p>
<ul>
<li>the UTME subjects you must write for that course;</li>
<li>the O'level subjects and grades you need;</li>
<li>Direct Entry requirements;</li>
<li>any special conditions set by the institution.</li>
</ul>
<p>Everyone writes <strong>Use of English</strong> plus three other subjects. Choosing the wrong three subjects for your course is one of the most costly UTME mistakes, because you may not be considered for admission even with a high score.</p>

<h2>How to check your subject combination</h2>
<ol>
<li>Open the brochure, the "Subject Combinations" page on jamb.gov.ng, or IBASS.</li>
<li>Search for your course, for example Accounting, Medicine and Surgery or Computer Science.</li>
<li>Note the three UTME subjects listed in addition to Use of English, and any "special considerations".</li>
<li>Check the O'level requirements, including any subject that must be a credit.</li>
<li>Repeat for each institution you are considering, because requirements can differ between them.</li>
<li>Make sure the subjects you register for at the CBT centre match what the brochure lists.</li>
</ol>

<h2>Has the syllabus changed for 2027?</h2>
<p>At the time of writing, we found no official JAMB notice of a new 2027 syllabus or of changes to subject combinations for the 2027 UTME. Several study sites report that the syllabus files on JAMB's portal are unchanged, and some claim changes to individual subjects that we could not confirm. If a new syllabus is announced, it will appear on jamb.gov.ng. Always compare any document you are given with JAMB's own copy.</p>

<h2>A simple study plan for the March UTME</h2>
<ul>
<li><strong>Weeks 1 to 2:</strong> download the syllabus for your four subjects, list every topic and mark the ones you find hardest.</li>
<li><strong>Weeks 3 to 8:</strong> work through the topics, using the recommended texts and past questions.</li>
<li><strong>Weeks 9 to 10:</strong> practise timed questions on a computer, because the UTME is computer-based.</li>
<li><strong>Final week:</strong> revise your weak topics, print your exam slip from JAMB's e-Facility, and check your centre and time.</li>
</ul>
<p>For Literature in English, check the set texts named in the syllabus, because questions come from those books.</p>

<h2>Related JAMB 2027 guides</h2>
<ul>
<li><a href="/blog/jamb-2027-utme-registration-dates-fees-profile-code">JAMB 2027 UTME registration: dates, fees and NIN profile code</a></li>
<li><a href="/blog/jamb-2027-pre-registration-how-to-do-it-free-on-your-phone">JAMB 2027 pre-registration: how to do it free on your phone</a></li>
<li><a href="/blog/jamb-2027-epin-form-price-how-to-buy-and-retrieve">JAMB 2027 e-PIN: price, how to buy and retrieve it</a></li>
<li><a href="/blog/real-jamb-portal-how-to-avoid-fake-jamb-websites">How to spot a fake JAMB portal</a></li>
</ul>

<h2>FAQ</h2>
<h3>Is the JAMB syllabus free?</h3>
<p>Yes. JAMB publishes it free on jamb.gov.ng and IBASS.</p>
<h3>What is IBASS?</h3>
<p>IBASS is JAMB's Integrated Brochure and Syllabus System, at ibass.jamb.gov.ng. It lets you look up courses, requirements and syllabuses in one place.</p>
<h3>How many subjects do I write in JAMB?</h3>
<p>Four: Use of English, which is compulsory, and three subjects that match your chosen course.</p>
<h3>When is the 2027 UTME?</h3>
<p>JAMB's website shows the UTME running from 15 to 26 March 2027.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://www.jamb.gov.ng" target="_blank" rel="noopener noreferrer">JAMB – official website (brochure, syllabus, subject combinations, UTME dates)</a></li>
<li><a href="https://ibass.jamb.gov.ng" target="_blank" rel="noopener noreferrer">JAMB – Integrated Brochure and Syllabus System (IBASS)</a></li>
<li><a href="https://edunest.com.ng/jamb-syllabus-2027/" target="_blank" rel="noopener noreferrer">Edunest – JAMB syllabus 2027</a></li>
<li><a href="https://sabiguide.com/jamb-syllabus-and-brochure/" target="_blank" rel="noopener noreferrer">SabiGuide – JAMB syllabus and brochure</a></li>
</ul>
HTML;
};
