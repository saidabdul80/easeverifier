<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Publishes "Nigeria Public Holidays 2027" (fixed dates, expected Islamic
 * holiday dates, weekend holidays and election days), as known on
 * 31 December 2026. Skipped if the slug already exists.
 */
return new class extends Migration
{
    private const SLUG = 'nigeria-public-holidays-2027-full-list-and-dates';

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
            'title' => 'Nigeria Public Holidays 2027: Full List and Dates',
            'slug' => self::SLUG,
            'excerpt' => 'Every Nigerian public holiday in 2027, from New Year\'s Day to Boxing Day, with the expected Sallah dates, the holidays that fall on weekends, and the election Saturdays to plan around.',
            'content' => trim(self::CONTENT),
            'featured_image' => '/images/blog/covers/news-3.jpg',
            'category' => 'News',
            'tags' => json_encode(['Public Holidays', 'Nigeria', '2027', 'Sallah', 'Calendar']),
            'status' => 'published',
            'published_at' => $now,
            'meta_title' => 'Nigeria Public Holidays 2027: Full List and Dates',
            'meta_description' => 'All Nigerian public holidays for 2027 with dates and weekdays, expected Eid-el-Fitr, Eid-el-Kabir and Maulud dates, weekend holidays and the 2027 election days.',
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
<p>Nigeria has 11 public holidays in 2027, which usually means about 13 days off because two days are declared for each Eid. Six holidays have fixed dates, two depend on Easter, and three Islamic holidays depend on the sighting of the moon, so their exact dates are confirmed only shortly before. Four fixed holidays fall on a Saturday or Sunday in 2027, and Eid-el-Maulud is expected on a Sunday, so the Federal Government may declare extra days off on the following Monday. The 2027 general elections also fall on two Saturdays in January and February. This list is based on what was known on 31 December 2026.</p>

<h2>Nigeria public holidays 2027 at a glance</h2>
<table>
<thead>
<tr><th>Holiday</th><th>Date</th><th>Day</th><th>Status</th></tr>
</thead>
<tbody>
<tr><td>New Year's Day</td><td>1 January 2027</td><td>Friday</td><td>Fixed</td></tr>
<tr><td>Eid-el-Fitr (end of Ramadan)</td><td>Around 9 to 11 March 2027</td><td>Tuesday to Thursday</td><td>Expected, depends on moon sighting</td></tr>
<tr><td>Good Friday</td><td>26 March 2027</td><td>Friday</td><td>Fixed by Easter</td></tr>
<tr><td>Easter Monday</td><td>29 March 2027</td><td>Monday</td><td>Fixed by Easter</td></tr>
<tr><td>Workers' Day</td><td>1 May 2027</td><td>Saturday</td><td>Fixed, falls on a weekend</td></tr>
<tr><td>Eid-el-Kabir (Eid al-Adha)</td><td>Around 16 to 18 May 2027</td><td>Sunday to Tuesday</td><td>Expected, depends on moon sighting</td></tr>
<tr><td>Democracy Day</td><td>12 June 2027</td><td>Saturday</td><td>Fixed, falls on a weekend</td></tr>
<tr><td>Eid-el-Maulud (Prophet's birthday)</td><td>Around 15 August 2027</td><td>Sunday</td><td>Expected, depends on moon sighting</td></tr>
<tr><td>Independence Day</td><td>1 October 2027</td><td>Friday</td><td>Fixed</td></tr>
<tr><td>Christmas Day</td><td>25 December 2027</td><td>Saturday</td><td>Fixed, falls on a weekend</td></tr>
<tr><td>Boxing Day</td><td>26 December 2027</td><td>Sunday</td><td>Fixed, falls on a weekend</td></tr>
</tbody>
</table>
<p>The Federal Government usually declares two working days for Eid-el-Fitr and two for Eid-el-Kabir, so the final number of days off is normally higher than the number of holidays.</p>

<h2>Fixed-date holidays</h2>
<ul>
<li><strong>New Year's Day, Friday 1 January:</strong> 2027 starts with a three-day weekend.</li>
<li><strong>Workers' Day, Saturday 1 May:</strong> marks the contribution of workers, with rallies organised by the labour unions.</li>
<li><strong>Democracy Day, Saturday 12 June:</strong> remembers the 12 June 1993 election and the return to civil rule.</li>
<li><strong>Independence Day, Friday 1 October:</strong> Nigeria's 67th independence anniversary, with a long weekend.</li>
<li><strong>Christmas Day and Boxing Day, Saturday 25 and Sunday 26 December:</strong> both fall on the weekend in 2027.</li>
</ul>

<h2>Easter 2027</h2>
<p>Easter Sunday is on 28 March 2027. That makes <strong>Good Friday 26 March</strong> and <strong>Easter Monday 29 March</strong>, a four-day weekend from Friday to Monday. Easter is not a fixed date, but its date is known years ahead, so these days will not change.</p>

<h2>The Islamic holidays: why the dates may move</h2>
<p>Eid-el-Fitr, Eid-el-Kabir and Eid-el-Maulud follow the Islamic lunar calendar. The exact day depends on the sighting of the new moon, which is announced in Nigeria by the Sultan of Sokoto, the President-General of the Nigerian Supreme Council for Islamic Affairs. The Federal Government then confirms the public holidays, usually a few days before.</p>
<ul>
<li><strong>Ramadan</strong> is expected to begin around 8 February 2027.</li>
<li><strong>Eid-el-Fitr</strong> marks the end of Ramadan. Astronomical estimates point to 9 or 10 March 2027, and Nigerian reports suggest 10 or 11 March, depending on the moon.</li>
<li><strong>Eid-el-Kabir</strong> is expected on Sunday 16 or Monday 17 May 2027. If it falls on Sunday, the government usually declares the following Monday and Tuesday as holidays.</li>
<li><strong>Eid-el-Maulud</strong> is expected around Sunday 15 August 2027.</li>
</ul>
<p>Use these as planning dates, and wait for the official announcement before booking anything that cannot be moved.</p>

<h2>Holidays that fall on a weekend</h2>
<p>In 2027, Workers' Day, Democracy Day, Christmas Day and Boxing Day all fall on a Saturday or Sunday, and Eid-el-Maulud is expected on a Sunday. When this happens, the Federal Government has often declared the next working day a public holiday. For example, when Christmas and Boxing Day fell on a weekend in 2021, it declared Monday 27 and Tuesday 28 December as holidays.</p>
<p>This is decided each time, not automatically. Possible extra days in 2027 include:</p>
<ul>
<li>Monday 3 May, for Workers' Day;</li>
<li>Monday 14 June, for Democracy Day;</li>
<li>Monday 16 August, for Eid-el-Maulud, if it falls on Sunday 15 August;</li>
<li>Monday 27 and Tuesday 28 December, for Christmas and Boxing Day.</li>
</ul>
<p>Announcements usually come from the Minister of Interior a few days before each holiday.</p>

<h2>Election days in 2027</h2>
<p>INEC has fixed the 2027 general elections for:</p>
<ul>
<li><strong>Saturday 16 January 2027:</strong> presidential and National Assembly elections;</li>
<li><strong>Saturday 6 February 2027:</strong> governorship and State House of Assembly elections.</li>
</ul>
<p>INEC moved these dates earlier in February 2026, after the Electoral Act 2026 changed the statutory timelines and concerns were raised about the original dates falling in Ramadan. Election days are not public holidays under the law, but movement is usually restricted while voting takes place, so most businesses close. Some state governments may also declare work-free days so that people can travel to vote.</p>

<h2>Long weekends to plan around</h2>
<ul>
<li><strong>1 to 3 January:</strong> New Year weekend, Friday to Sunday.</li>
<li><strong>26 to 29 March:</strong> Easter, Friday to Monday.</li>
<li><strong>Around 9 to 11 March:</strong> Eid-el-Fitr, likely midweek.</li>
<li><strong>Around 16 to 18 May:</strong> Eid-el-Kabir, possibly Sunday to Tuesday.</li>
<li><strong>1 to 3 October:</strong> Independence Day weekend, Friday to Sunday.</li>
<li><strong>25 to 28 December:</strong> Christmas, if the Monday and Tuesday are declared holidays.</li>
</ul>

<h2>Tips for businesses and workers</h2>
<ul>
<li><strong>Payroll and deadlines:</strong> banks, government offices and many portals close or slow down on public holidays. Plan payments, filings and applications a few days before each break.</li>
<li><strong>Sallah dates:</strong> keep some flexibility in March and May until the Islamic holiday dates are announced.</li>
<li><strong>Staff rotas:</strong> agree holiday cover early for the Easter and Christmas periods, and around the election Saturdays.</li>
<li><strong>Beware of fake holiday notices:</strong> fake "public holiday" messages often circulate on WhatsApp. Check the Federal Ministry of Interior's official channels or reputable news outlets before you act on one.</li>
</ul>

<h2>FAQ</h2>
<h3>How many public holidays does Nigeria have in 2027?</h3>
<p>Eleven holidays: New Year's Day, Eid-el-Fitr, Good Friday, Easter Monday, Workers' Day, Eid-el-Kabir, Democracy Day, Eid-el-Maulud, Independence Day, Christmas and Boxing Day. Because two days are usually declared for each Eid, that is normally about 13 days off, plus any Mondays added for holidays that fall on weekends.</p>
<h3>When is Sallah in 2027?</h3>
<p>Eid-el-Fitr is expected around 9 to 11 March 2027, and Eid-el-Kabir around 16 to 18 May 2027. The exact dates depend on the moon sighting.</p>
<h3>Is election day a public holiday in Nigeria?</h3>
<p>No, it is not a public holiday under the law. Movement is usually restricted during voting, though, and some states declare work-free days.</p>
<h3>Who declares public holidays in Nigeria?</h3>
<p>The Federal Government, usually through the Minister of Interior, under the Public Holidays Act.</p>
HTML;
};
