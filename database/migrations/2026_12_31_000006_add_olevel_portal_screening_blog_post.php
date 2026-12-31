<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * B2B post for schools: verifying O'level results through the portal during
 * admission / post-UTME screening instead of collecting uploaded scans.
 * Field names and endpoints match the live result API (routes/api.php v1/results).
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
                'title' => 'Admission Screening: Verify O\'level Results on Your School Portal Instead of Collecting Uploads',
                'slug' => 'verify-olevel-results-on-school-portal-during-admission-screening',
                'excerpt' => 'Most school portals still ask applicants to upload a photo of their WAEC or NECO result, then staff check it by hand. Here is how to verify WAEC, NECO, NABTEB and NBAIS results directly from your screening portal, what to collect from candidates, and how to handle the data properly.',
                'category' => 'Technical',
                'cover' => '/images/blog/covers/technical-2.jpg',
                'tags' => ['Result Verification', 'Post-UTME', 'Admission Screening', 'WAEC', 'NECO', 'API'],
                'meta_title' => 'Verify O\'level Results on Your Admission Portal',
                'meta_description' => 'How universities, polytechnics and schools can verify WAEC, NECO, NABTEB and NBAIS results from their screening portal instead of collecting uploads and checking them by hand.',
                'content' => self::SCREENING,
            ],
        ];
    }

    private const SCREENING = <<<'HTML'
<h2>Quick summary</h2>
<p>During admission or post-UTME screening, most Nigerian school portals ask applicants to upload a scan or phone photo of their O'level result. Admissions staff then open each file, read the grades, and sometimes check them again on the exam board's website. It is slow, it is easy to fake, and it falls apart when thousands of candidates apply in the same few weeks.</p>
<p>A better approach is to let the portal fetch the result itself. The candidate types in their exam details and result checker PIN, the portal sends them to a verification API, and the grades come back from the exam board's own result service. Staff review structured data, not pictures. This guide explains how that works, what to collect, and what to watch out for.</p>

<h2>What goes wrong with uploaded results</h2>
<ul>
<li><strong>Edited images are easy to make.</strong> Changing a D7 to a C6 on a screenshot takes seconds with a free photo app. A tired screener looking at hundreds of files a day will not catch every one.</li>
<li><strong>Manual checking does not scale.</strong> If a staff member takes three minutes per candidate to open a file, read it and re-check it online, 5,000 applicants is roughly 250 hours of work, in the busiest weeks of the year.</li>
<li><strong>Uploads are often unreadable.</strong> Blurry photos, cropped printouts and dark scans lead to back-and-forth emails, missed deadlines and unhappy candidates.</li>
<li><strong>Grades get typed in wrongly.</strong> When staff copy grades from an image into a spreadsheet to compute eligibility, typing mistakes creep in, and a candidate can be wrongly rejected.</li>
<li><strong>Files pile up.</strong> Thousands of result images, often with photos and personal details, end up sitting on a server or in someone's email with no clear retention rule.</li>
</ul>

<h2>How portal verification works</h2>
<p>Instead of an upload field, the screening form has a short "Verify my O'level result" step:</p>
<ol>
<li><strong>The candidate chooses the exam board.</strong> WAEC, NECO, NABTEB or NBAIS.</li>
<li><strong>They enter the exam details.</strong> Exam number, year, exam type (for WAEC, May/June or Nov/Dec), and the PIN and serial or token from their result checker card.</li>
<li><strong>Your server calls the verification API.</strong> The request goes from your backend, never from the browser, so your API key stays private.</li>
<li><strong>The result comes back as data.</strong> Candidate name, exam number, year, centre, and a list of subjects with grades.</li>
<li><strong>Your portal checks it automatically.</strong> It compares the name with the applicant's JAMB or application name, and the subjects and grades with the course's O'level requirements.</li>
<li><strong>Staff only review the exceptions.</strong> Name mismatches, combined sittings or results the board could not return go to a review queue. The rest move on.</li>
</ol>

<h2>What to collect from candidates</h2>
<p>Each board asks for slightly different details. If you use the EaseVerifier result API, these are the fields each board expects:</p>
<table>
<thead><tr><th>Board</th><th>Fields to collect</th></tr></thead>
<tbody>
<tr><td>WAEC</td><td>Exam number, exam year, exam type, result checker PIN and card serial number</td></tr>
<tr><td>NECO</td><td>Registration number, exam year, exam type and result token</td></tr>
<tr><td>NABTEB</td><td>Candidate number, exam type, exam year, card serial number and PIN</td></tr>
<tr><td>NBAIS</td><td>Exam number, year, month of the exam and PIN</td></tr>
</tbody>
</table>
<p>You do not need to hard-code these. A <code>form</code> endpoint for each board returns the current list of fields and the allowed options, such as exam years and exam types, so your portal can build its dropdowns from it.</p>
<p>Two practical points:</p>
<ul>
<li><strong>The candidate needs a result checker PIN or token.</strong> Each check uses the card the same way it would on the board's own website. Tell candidates in your screening instructions to buy a genuine card, and not to share it on social media.</li>
<li><strong>Allow two sittings.</strong> Many courses accept results from up to two sittings. Give the form a "Add a second result" option rather than forcing candidates to choose one.</li>
</ul>

<h2>A sample request</h2>
<p>Here is what a WAEC check looks like from your server. Replace the values with the candidate's details and your own API key.</p>
<pre><code>curl -X POST https://verify.ashlabtech.ng/api/v1/results/waec/fetch \
  -H "X-API-Key: YOUR_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "txtExamNumber": "4250101001",
    "ExamYear": "2025",
    "ExamType": "MAY/JUN",
    "txtPIN": "CANDIDATE_PIN",
    "txtCardSerialNo": "CANDIDATE_SERIAL"
  }'</code></pre>
<p>The other boards work the same way at <code>/api/v1/results/neco/fetch</code>, <code>/nabteb/fetch</code> and <code>/nbais/fetch</code>, with their own field names. To get the exact fields and options for a board first, call the matching <code>GET /api/v1/results/{board}/form</code> endpoint.</p>
<p>A successful response has <code>"success": true</code> and a <code>data</code> object holding the candidate's details and a <code>subjects</code> list, where each entry has a subject name and grade. A failed check returns <code>"success": false</code> with an <code>error</code> message and an <code>error_code</code>, for example when the PIN is wrong or the board's service is busy.</p>
<p>Use a test API key while you build. Test keys return sample results, so you can finish your portal without using real candidates' PINs.</p>

<h2>Checking grades against course requirements</h2>
<p>Once the grades are data, eligibility checks become simple rules. Most degree courses ask for five credit passes (A1 to C6), including English Language and Mathematics, in no more than two sittings, plus specific subjects for each course. Always take the exact list from JAMB's official brochure for each course, which is published on <a href="https://www.jamb.gov.ng" target="_blank" rel="noopener noreferrer">jamb.gov.ng</a>. Our guide to the <a href="/blog/jamb-2027-syllabus-and-brochure-official-download">JAMB 2027 syllabus and brochure</a> shows where to find it.</p>
<p>A simple way to set this up:</p>
<ol>
<li>Store each course's required subjects and minimum grade in a table.</li>
<li>Map the subject names the boards return to your own list. For example, treat "English Language" and "English Lang." as the same subject.</li>
<li>Combine the candidate's sittings, keep the best grade per subject, and count the credits.</li>
<li>Mark the candidate as eligible, not eligible, or needs review, and show staff why.</li>
</ol>

<h2>Matching the result to the applicant</h2>
<p>A genuine result can still belong to someone else, for example if a candidate borrows a sibling's details. Build these checks into the portal:</p>
<ul>
<li><strong>Name match.</strong> Compare the name on the result with the name on the JAMB record or application. Allow for order changes and middle names, and send close but not exact matches to review.</li>
<li><strong>One result, one applicant.</strong> Do not let the same exam number be attached to two different applicants in the same session.</li>
<li><strong>Keep a record of the check.</strong> Store when the result was verified, by which board, and the reference returned, so you can answer queries later.</li>
</ul>

<h2>Handling candidate data properly</h2>
<p>Results and PINs are personal data. The Nigeria Data Protection Act 2023 expects you to collect only what you need, tell people why, keep it secure and not keep it longer than necessary. In practice:</p>
<ul>
<li><strong>Tell candidates what happens.</strong> Add a short notice on the form explaining that their result will be checked with the exam board through a verification service, and ask them to agree before they submit.</li>
<li><strong>Do not store PINs.</strong> Send them to the API and then discard them. Store the grades and the verification record, not the card details.</li>
<li><strong>Keep the API key on the server.</strong> Never put it in your JavaScript or mobile app. Anyone who finds it could run checks on your account.</li>
<li><strong>Set a retention period.</strong> Decide how long screening records are kept after admission closes, and delete what you no longer need.</li>
</ul>

<h2>Upload versus portal verification</h2>
<table>
<thead><tr><th></th><th>Upload and manual check</th><th>Portal verification</th></tr></thead>
<tbody>
<tr><td>Where the grades come from</td><td>An image the candidate supplies</td><td>The exam board's result service</td></tr>
<tr><td>Edited results</td><td>Hard to spot</td><td>Not possible to submit</td></tr>
<tr><td>Staff time</td><td>Minutes per candidate</td><td>Only for flagged cases</td></tr>
<tr><td>Eligibility check</td><td>Read and typed by hand</td><td>Automatic from structured grades</td></tr>
<tr><td>Stored data</td><td>Thousands of image files</td><td>Grades and a verification record</td></tr>
</tbody>
</table>

<h2>Rolling it out</h2>
<ul>
<li><strong>Start with a pilot.</strong> Run portal verification for one faculty or one screening exercise before switching everyone over.</li>
<li><strong>Keep a fallback.</strong> Some older results, or results the board's service cannot return at that moment, will still need a manual route. Keep it, but make it the exception.</li>
<li><strong>Write clear instructions for candidates.</strong> Explain which card to buy, where to find the exam number, and what to do if the check fails. Link to step-by-step help such as <a href="/blog/how-to-check-waec-result-online-step-by-step">how to check your WAEC result</a> and <a href="/blog/how-to-check-neco-result-online-step-by-step">how to check your NECO result</a>.</li>
<li><strong>Plan for peak days.</strong> Screening traffic spikes close to deadlines. Queue checks if the board's service is slow, and tell the candidate their result is being verified rather than showing an error.</li>
</ul>

<h2>FAQ</h2>
<h3>Does this replace the exam boards' own verification services?</h3>
<p>No. WAEC, NECO and the other boards run their own services for institutions, and you can use them. A verification API is useful when you want checks to happen inside your own portal, for many candidates at once, without staff logging into several websites.</p>
<h3>What if a candidate is still awaiting their result?</h3>
<p>Let them mark the result as "awaiting result" and verify it later, before a set deadline. The portal can remind them and lock the admission offer until it is verified.</p>
<h3>Can we verify results we already collected as uploads?</h3>
<p>Only if you have the details the board needs, including a usable PIN or token. For past applicants, it is usually easier to ask shortlisted candidates to complete the verification step.</p>
<h3>Who pays for the result checker card?</h3>
<p>Usually the candidate, as they would to check their own result. Some schools include it in the screening fee and supply PINs themselves. EaseVerifier's API can also sell result checker PINs if you prefer that route.</p>

<h2>Get started</h2>
<p>If you run a school portal and want to try this, <a href="https://verify.ashlabtech.ng">create an EaseVerifier account</a>, generate a test API key, and build the verification step against the sample results first. When you are ready, switch to a live key.</p>
HTML;
};
