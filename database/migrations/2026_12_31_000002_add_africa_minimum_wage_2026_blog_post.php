<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Publishes "Minimum Wage in Africa 2026" (all 54 countries, plus 2027 changes),
 * as reported up to 31 December 2026. Skipped if the slug already exists.
 */
return new class extends Migration
{
    private const SLUG = 'minimum-wage-in-africa-2026-all-54-countries-and-2027-changes';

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
            'title' => 'Minimum Wage in Africa 2026: All 54 Countries and the 2027 Changes',
            'slug' => self::SLUG,
            'excerpt' => 'The legal minimum wage in every African country for 2026, from Seychelles at about US$490 a month to Uganda at under US$2, plus the rises already announced for 2027 in Ghana, South Africa, Namibia and Nigeria.',
            'content' => trim(self::CONTENT),
            'featured_image' => '/images/blog/covers/news-2.jpg',
            'category' => 'News',
            'tags' => json_encode(['Minimum Wage', 'Africa', 'Nigeria', 'Ghana', 'South Africa', 'Salaries']),
            'status' => 'published',
            'published_at' => $now,
            'meta_title' => 'Minimum Wage in Africa 2026: All 54 Countries',
            'meta_description' => 'Minimum wage in all 54 African countries for 2026 in local currency and US dollars, the highest and lowest rates, and the changes confirmed for 2027.',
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
<p>Minimum wages across Africa range from more than US$490 a month in Seychelles to less than US$2 in Uganda and Burundi, where the legal rates have not been updated in decades. Most countries set a monthly or hourly floor by decree or labour law. A few, including Ethiopia, Rwanda, Somalia and South Sudan, have no working national minimum for the private sector. Nigeria's minimum wage is NGN 70,000 a month, worth about US$53, and is due for review in 2027. Ghana has already confirmed a rise for 1 January 2027. This guide lists the rate in all 54 African countries as reported up to December 2026.</p>

<h2>How to read the table</h2>
<ul>
<li><strong>Local amount first.</strong> Minimum wages are set in local currency. The US dollar figure is only a rough guide, converted at October 2026 exchange rates. It will move as currencies rise and fall.</li>
<li><strong>Monthly, daily or hourly.</strong> Each country sets its rate differently. Monthly dollar figures for daily and hourly rates assume a normal full-time working month.</li>
<li><strong>General rate only.</strong> Many countries set higher rates for particular sectors, such as mining, banking or security. Where only sector rates exist, we say so.</li>
<li><strong>Some figures are uncertain.</strong> Several countries rarely publish updates, and sources disagree. Where that happens we show the range or say that sources differ.</li>
</ul>

<h2>Minimum wage in all 54 African countries</h2>
<table>
<thead>
<tr><th>Country</th><th>Minimum wage</th><th>About US$ a month</th><th>In force since</th><th>Notes</th></tr>
</thead>
<tbody>
<tr><td>Algeria</td><td>DZD 24,000 a month</td><td>$178</td><td>1 Jan 2026</td><td>Up from DZD 20,000.</td></tr>
<tr><td>Angola</td><td>AOA 100,000 a month</td><td>$108</td><td>Sep 2025</td><td>Large companies. Micro-enterprises: AOA 50,000.</td></tr>
<tr><td>Benin</td><td>XOF 52,000 a month</td><td>$89</td><td>1 Jan 2023</td><td></td></tr>
<tr><td>Botswana</td><td>BWP 9.06 an hour</td><td>$154</td><td>Not confirmed</td><td>Most private-sector work. Sector rates vary.</td></tr>
<tr><td>Burkina Faso</td><td>XOF 45,000 a month</td><td>$77</td><td>1 Jul 2023</td><td>Non-agricultural work.</td></tr>
<tr><td>Burundi</td><td>BIF 160 a day</td><td>Under $2</td><td>1988</td><td>Never updated. Symbolic only.</td></tr>
<tr><td>Cabo Verde</td><td>CVE 17,000 a month</td><td>$172</td><td>1 Jan 2025</td><td></td></tr>
<tr><td>Cameroon</td><td>XAF 43,969 a month</td><td>$75</td><td>Feb 2024</td><td>Some sources quote XAF 60,000 for private non-farm work.</td></tr>
<tr><td>Central African Republic</td><td>XAF 35,000 a month</td><td>$60</td><td>Not confirmed</td><td></td></tr>
<tr><td>Chad</td><td>XAF 60,000 a month</td><td>$102</td><td>2011</td><td></td></tr>
<tr><td>Comoros</td><td>No current statutory rate</td><td>Not set</td><td>Not applicable</td><td>KMF 30,000 to 55,000 is quoted as a benchmark.</td></tr>
<tr><td>Côte d'Ivoire</td><td>XOF 75,000 a month</td><td>$128</td><td>1 Jan 2023</td><td></td></tr>
<tr><td>DR Congo</td><td>CDF 21,500 a day</td><td>$242</td><td>Jan 2026</td><td>About CDF 559,000 a month. Last phase of a 2025 decree.</td></tr>
<tr><td>Djibouti</td><td>No national minimum</td><td>Not set</td><td>Not applicable</td><td>Abolished in the 2006 Labour Code.</td></tr>
<tr><td>Egypt</td><td>EGP 7,000 a month</td><td>$133</td><td>1 Mar 2025</td><td>Private sector. Public sector: EGP 8,000 from Jul 2026.</td></tr>
<tr><td>Equatorial Guinea</td><td>XAF 129,035 a month</td><td>$220</td><td>2019</td><td></td></tr>
<tr><td>Eritrea</td><td>No national rate published</td><td>$24</td><td>Not confirmed</td><td>ERN 360 is quoted as a civil-service floor.</td></tr>
<tr><td>Eswatini</td><td>Set by sector</td><td>$119</td><td>2024</td><td>About SZL 1,965 a month for a general labourer.</td></tr>
<tr><td>Ethiopia</td><td>No private-sector minimum</td><td>$37</td><td>Sep 2025</td><td>Public sector: ETB 6,000 a month.</td></tr>
<tr><td>Gabon</td><td>XAF 150,000 a month</td><td>$255</td><td>2010</td><td></td></tr>
<tr><td>The Gambia</td><td>No national rate</td><td>$20</td><td>Not confirmed</td><td>GMD 50 a day is the usual benchmark.</td></tr>
<tr><td>Ghana</td><td>GHS 21.77 a day</td><td>$56</td><td>1 Jan 2026</td><td><strong>Rises to GHS 25.04 a day on 1 Jan 2027.</strong></td></tr>
<tr><td>Guinea</td><td>GNF 550,000 a month</td><td>$63</td><td>2023</td><td>Up from GNF 440,000.</td></tr>
<tr><td>Guinea-Bissau</td><td>Sources differ</td><td>$30 to $100</td><td>Not confirmed</td><td>XOF 19,030 (2017) or XOF 59,000.</td></tr>
<tr><td>Kenya</td><td>KES 18,047 a month</td><td>$139</td><td>1 May 2026</td><td>General labourer in main cities. Varies by job and town.</td></tr>
<tr><td>Lesotho</td><td>Set by sector</td><td>$120 to $135</td><td>Not confirmed</td><td>LSL 2,000 to 2,242 a month is quoted.</td></tr>
<tr><td>Liberia</td><td>USD 143 a month</td><td>$143</td><td>2015 law</td><td>A bill for USD 250 passed the House in Mar 2026. Not yet law.</td></tr>
<tr><td>Libya</td><td>LYD 1,000 a month</td><td>$156</td><td>2025</td><td>Up from LYD 450.</td></tr>
<tr><td>Madagascar</td><td>MGA 262,680 a month</td><td>$58</td><td>2024</td><td>Non-agricultural work.</td></tr>
<tr><td>Malawi</td><td>MWK 126,000 a month</td><td>$72</td><td>1 Jul 2025</td><td>About 40% higher than before.</td></tr>
<tr><td>Mali</td><td>XOF 40,000 a month</td><td>$68</td><td>Not confirmed</td><td></td></tr>
<tr><td>Mauritania</td><td>MRU 4,500 a month</td><td>$112</td><td>Not confirmed</td><td>A 12% rise approved in Apr 2026 is not confirmed in force.</td></tr>
<tr><td>Mauritius</td><td>MUR 17,745 a month</td><td>$374</td><td>1 Jan 2026</td><td></td></tr>
<tr><td>Morocco</td><td>MAD 3,423 a month</td><td>$352</td><td>1 Jan 2026</td><td>Private non-agricultural work (SMIG).</td></tr>
<tr><td>Mozambique</td><td>From MZN 7,072 a month</td><td>$111</td><td>Apr 2026</td><td>19 sector rates. Agriculture is the lowest.</td></tr>
<tr><td>Namibia</td><td>NAD 18 an hour</td><td>$212</td><td>1 Jan 2025</td><td><strong>Domestic, farm and security workers reach the full rate on 1 Jan 2027.</strong></td></tr>
<tr><td>Niger</td><td>XOF 42,000 a month</td><td>$72</td><td>Oct 2025</td><td></td></tr>
<tr><td>Nigeria</td><td>NGN 70,000 a month</td><td>$53</td><td>2024</td><td><strong>Review due in 2027.</strong></td></tr>
<tr><td>Republic of the Congo</td><td>XAF 70,400 a month</td><td>$120</td><td>1 Jan 2025</td><td>First rise since 2008.</td></tr>
<tr><td>Rwanda</td><td>No minimum in practice</td><td>Not set</td><td>Not applicable</td><td>The last rate dates from 1974.</td></tr>
<tr><td>São Tomé and Príncipe</td><td>STN 3,000 a month</td><td>$137</td><td>Not confirmed</td><td>Some sources give STN 2,600.</td></tr>
<tr><td>Senegal</td><td>XOF 64,223 a month</td><td>$109</td><td>1 Jul 2023</td><td></td></tr>
<tr><td>Seychelles</td><td>SCR 40.95 an hour</td><td>$491</td><td>1 Apr 2025</td><td>Highest in Africa.</td></tr>
<tr><td>Sierra Leone</td><td>SLE 1,200 a month</td><td>$49</td><td>1 Apr 2026</td><td>Up from SLE 800.</td></tr>
<tr><td>Somalia</td><td>No statutory minimum</td><td>Not set</td><td>Not applicable</td><td></td></tr>
<tr><td>South Africa</td><td>ZAR 30.23 an hour</td><td>$317</td><td>1 Mar 2026</td><td><strong>A rise from 1 Mar 2027 is proposed.</strong></td></tr>
<tr><td>South Sudan</td><td>No statutory minimum</td><td>Not set</td><td>Not applicable</td><td></td></tr>
<tr><td>Sudan</td><td>Unclear</td><td>Not set</td><td>Not applicable</td><td>Conflicting figures. None verified.</td></tr>
<tr><td>Tanzania</td><td>TZS 175,000 a month</td><td>$66</td><td>1 Jan 2026</td><td>General floor. Sector floors run from TZS 80,000 to 765,900.</td></tr>
<tr><td>Togo</td><td>XOF 52,500 a month</td><td>$89</td><td>2023</td><td>Some sources still list XOF 35,000.</td></tr>
<tr><td>Tunisia</td><td>TND 555 a month</td><td>$185</td><td>1 Jan 2026</td><td>48-hour week, non-agricultural work.</td></tr>
<tr><td>Uganda</td><td>UGX 6,000 a month</td><td>Under $2</td><td>1984</td><td>Never updated.</td></tr>
<tr><td>Zambia</td><td>ZMW 1,698.60 a month</td><td>$85</td><td>Jan 2024</td><td>General category. Varies by sector.</td></tr>
<tr><td>Zimbabwe</td><td>USD 150 a month</td><td>$150</td><td>2024</td><td>National baseline. Sector agreements pay more.</td></tr>
</tbody>
</table>

<h2>Highest and lowest minimum wages in Africa</h2>
<h3>Highest (approximate US$ a month)</h3>
<ol>
<li>Seychelles: about $491</li>
<li>Mauritius: about $374</li>
<li>Morocco: about $352</li>
<li>South Africa: about $317</li>
<li>Gabon: about $255</li>
<li>DR Congo: about $242</li>
<li>Equatorial Guinea: about $220</li>
<li>Namibia: about $212</li>
<li>Tunisia: about $185</li>
<li>Algeria: about $178</li>
</ol>
<h3>Lowest (where a legal rate exists)</h3>
<ul>
<li><strong>Uganda and Burundi:</strong> under $2 a month, because their legal rates date from 1984 and 1988 and were never updated. In practice, wages are set by the market.</li>
<li><strong>The Gambia:</strong> about $20 a month on the usual daily benchmark.</li>
<li><strong>Ethiopia:</strong> about $37, and that applies only to the public sector.</li>
<li><strong>Sierra Leone:</strong> about $49, even after a 50% rise in April 2026.</li>
<li><strong>Nigeria:</strong> about $53, because the naira has fallen sharply since the NGN 70,000 rate was set in 2024.</li>
</ul>

<h2>Changes already announced for 2027</h2>
<ul>
<li><strong>Ghana:</strong> the National Tripartite Committee agreed a two-year deal on 10 November 2026. The daily minimum wage rises 15% from GHS 21.77 to <strong>GHS 25.04 on 1 January 2027</strong>, and to GHS 28.79 in 2028. On a 27-day month, that is about GHS 676 a month. The committee also recommended making the minimum wage tax-free.</li>
<li><strong>South Africa:</strong> the National Minimum Wage Commission proposed in December 2026 that the rate rise by inflation plus one percentage point from <strong>1 March 2027</strong>. This is a proposal. Public comments close on 11 January 2027, and the final rate will be gazetted before March.</li>
<li><strong>Namibia:</strong> domestic, agricultural and security workers, who were phased in at a lower rate, move to the full NAD 18 an hour on <strong>1 January 2027</strong>.</li>
<li><strong>Nigeria:</strong> the National Minimum Wage Act 2024 requires a review every three years. The Federal Government has said the NGN 70,000 rate is due for review on 1 June 2027. Labour unions want talks to start sooner and want future rises linked to inflation. No new figure has been agreed.</li>
<li><strong>Liberia:</strong> a bill to raise the minimum wage to USD 250 a month passed the House of Representatives in March 2026, but it is not yet law.</li>
</ul>
<p>We found no confirmed 2027 changes for the other countries at the time of writing. Many countries, including Morocco, Tunisia, Mauritius and Kenya, adjust their rates every year, so further announcements are likely. We will update this table when they are confirmed.</p>

<h2>Major changes during 2026</h2>
<ul>
<li><strong>Algeria:</strong> up 20% to DZD 24,000 a month from 1 January 2026.</li>
<li><strong>Morocco:</strong> the private-sector SMIG rose to about MAD 3,423 a month from 1 January 2026.</li>
<li><strong>Tunisia:</strong> up about 5% to TND 555 a month from 1 January 2026.</li>
<li><strong>Tanzania:</strong> a new general floor of TZS 175,000 a month from 1 January 2026.</li>
<li><strong>Ghana:</strong> up 9% to GHS 21.77 a day from 1 January 2026.</li>
<li><strong>Mauritius:</strong> up to MUR 17,745 a month from 1 January 2026.</li>
<li><strong>South Africa:</strong> up 5% to ZAR 30.23 an hour from 1 March 2026.</li>
<li><strong>Sierra Leone:</strong> up 50% to SLE 1,200 a month from 1 April 2026.</li>
<li><strong>Mozambique:</strong> new sector rates approved in April 2026.</li>
<li><strong>Kenya:</strong> a general rise of about 12% from 1 May 2026.</li>
<li><strong>Egypt:</strong> the public-sector minimum rose to EGP 8,000 a month in July 2026. The private-sector rate stayed at EGP 7,000.</li>
</ul>

<h2>Why the numbers are hard to compare</h2>
<p>A higher dollar figure does not always mean workers are better off. Prices differ a lot from one country to another, and in many African economies most people work in the informal sector, where the legal minimum is rarely enforced. Exchange rates also distort the picture. Nigeria's rate, for example, more than doubled in naira terms in 2024, from NGN 30,000 to NGN 70,000, but the naira's fall means it is worth only about US$53 a month.</p>
<p>The table is a guide to the legal floor, not to typical pay. Employers should check the current rate and any sector rules with the labour ministry in the country concerned.</p>

<h2>FAQ</h2>
<h3>Which African country has the highest minimum wage?</h3>
<p>Seychelles, at SCR 40.95 an hour, or roughly US$490 a month for a full-time worker. Mauritius and Morocco follow.</p>
<h3>What is the minimum wage in Nigeria?</h3>
<p>NGN 70,000 a month under the National Minimum Wage Act 2024. It is due for review in 2027.</p>
<h3>Does every African country have a minimum wage?</h3>
<p>No. Djibouti abolished its national rate in 2006. Somalia and South Sudan have no statutory minimum, Rwanda's last rate dates from 1974, and Ethiopia sets a minimum only for the public sector.</p>
<h3>How often do minimum wages change?</h3>
<p>It varies. South Africa, Ghana, Morocco, Tunisia and Mauritius review theirs most years. Others, such as Gabon (2010) and Chad (2011), have not changed for more than a decade.</p>

HTML;
};
