<?php

namespace App\Support;

use App\Models\BlogPost;

/**
 * Adds the "official sources" list and the non-affiliation notice to a post's HTML.
 *
 * It is added when the post is served (web page and API), not stored, so every
 * post, including future ones written in the admin, carries it.
 */
class BlogPostNotice
{
    /** Agency => [pattern matched in the post, label, official website]. */
    private const AGENCIES = [
        'FMYD' => ['/\b(YEIDEP|Ministry of Youth Development)\b/', 'Federal Ministry of Youth Development', 'https://fmyd.gov.ng'],
        'NIMC' => ['/\b(NIMC|NIN|vNIN)\b/', 'National Identity Management Commission (NIMC)', 'https://nimc.gov.ng'],
        'CBN' => ['/\b(CBN|Central Bank of Nigeria)\b/', 'Central Bank of Nigeria (CBN)', 'https://www.cbn.gov.ng'],
        'NIBSS' => ['/\b(NIBSS|BVN|NRBVN)\b/', 'Nigeria Inter-Bank Settlement System (NIBSS), BVN', 'https://nibss-plc.com.ng'],
        'CAC' => ['/\b(CAC|Corporate Affairs Commission|iCRP)\b/', 'Corporate Affairs Commission (CAC)', 'https://www.cac.gov.ng'],
        'WAEC' => ['/\b(WAEC|WASSCE)\b/', 'West African Examinations Council (WAEC)', 'https://www.waecnigeria.org'],
        'NECO' => ['/\bNECO\b/', 'National Examinations Council (NECO)', 'https://neco.gov.ng'],
        'JAMB' => ['/\b(JAMB|UTME)\b/', 'Joint Admissions and Matriculation Board (JAMB)', 'https://jamb.gov.ng'],
        'NCC' => ['/\b(NCC|Nigerian Communications Commission)\b/', 'Nigerian Communications Commission (NCC)', 'https://www.ncc.gov.ng'],
        'NDPC' => ['/\b(NDPC|Data Protection Commission)\b/', 'Nigeria Data Protection Commission (NDPC)', 'https://ndpc.gov.ng'],
        'FCCPC' => ['/\bFCCPC\b/', 'Federal Competition and Consumer Protection Commission (FCCPC)', 'https://fccpc.gov.ng'],
        'NRS' => ['/\b(NRS|FIRS|Tax ID|TIN)\b/', 'Nigeria Revenue Service (NRS, formerly FIRS)', 'https://www.nrs.gov.ng'],
    ];

    public static function apply(BlogPost $post): string
    {
        return self::appendTo((string) $post->content, $post->title.' '.$post->content);
    }

    public static function appendTo(string $html, ?string $scanText = null): string
    {
        if (str_contains($html, 'data-blog-notice')) {
            return $html;
        }

        $text = strip_tags($scanText ?? $html);
        $agencies = array_filter(self::AGENCIES, fn (array $a) => preg_match($a[0], $text) === 1);

        $list = '';
        foreach ($agencies as [, $label, $url]) {
            $list .= '<li><a href="'.e($url).'" target="_blank" rel="noopener noreferrer">'.e($label).'</a> &ndash; '.e(parse_url($url, PHP_URL_HOST)).'</li>';
        }

        $names = $agencies === [] ? 'any government agency' : implode(', ', array_keys($agencies));

        $notice = '<aside class="blog-notice" data-blog-notice>';
        if ($list !== '') {
            $notice .= '<h2>Official websites</h2>'
                .'<p>Always do your registration, payment or data change on the official website, or in person at an accredited office:</p>'
                .'<ul>'.$list.'</ul>';
        }
        $notice .= '<p><strong>Disclaimer:</strong> EaseVerifier is a product of AshLab Technologies, an independent private company. '
            .'We are not affiliated with, endorsed by, or acting for '.e($names).'. '
            .'This article is general information, not legal or financial advice. Fees, dates and procedures can change, so confirm them on the official website before you act.</p>'
            .'</aside>';

        return $html."\n\n".$notice;
    }
}
