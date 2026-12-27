<?php

return [
    [
        'title' => 'NIMC Act 2026 for Businesses: Consent, Penalties and Vendor Choice',
        'slug' => 'nimc-act-2026-business-compliance-guide',
        'excerpt' => 'The NIMC Act 2026 puts consent first, adds criminal penalties and can hold executives personally liable. Here is what businesses that verify NIN should do now.',
        'category' => 'Compliance',
        'tags' => ['NIMC Act 2026', 'KYC', 'Compliance', 'NIN'],
        'meta_title' => 'NIMC Act 2026: What It Means for Businesses',
        'meta_description' => 'Consent-first data sharing, tougher penalties and executive liability: a practical NIMC Act 2026 compliance guide for Nigerian businesses that verify NIN.',
        'published_at' => '2026-12-03 10:15:00',
        'content' => <<<'HTML'
<h2>Quick summary</h2>
<p>President Tinubu signed the National Identity Management Commission Act 2026 on 26 June 2026, repealing the 2007 Act, and legal commentators report that enforcement began on 2 July 2026. For any business that checks a customer's NIN, the headline points are simple: identity data should flow only with the holder's consent (with a few exceptions), unauthorised access is now a criminal matter, and the people running a company can be held personally responsible. Implementing regulations are still pending, so more detail is coming.</p>
<p>This post looks at the Act from a business and compliance point of view. It is general information, not legal advice. Always read the official text published by NIMC at <a href="https://nimc.gov.ng" target="_blank" rel="noopener noreferrer">nimc.gov.ng</a> and speak to your own lawyer.</p>

<figure><img src="/images/blog/posts/nimc-act-2026-business-compliance-guide.jpg" alt="Reviewing and signing compliance paperwork" width="1024" height="683" loading="lazy"><figcaption>Photo: <a href="https://www.rawpixel.com/image/3304953/free-photo-image-legal-paper-office-work-report" target="_blank" rel="noopener noreferrer">rawpixel via rawpixel</a>, CC0 (public domain)</figcaption></figure>

<h2>What the Act changes for businesses</h2>
<h3>NIN is now the core identifier in law</h3>
<p>The Act gives the NIN a firm statutory footing as the main identifier across banking, tax, land, pensions and credit. If your onboarding already relies on NIN, nothing about that changes. What changes is the weight of the rules around how you obtain and use NIN data.</p>
<h3>Consent comes first</h3>
<p>Access to a person's identity data is built around their consent. Commentary on the Act lists exceptions for court orders, criminal investigations and "public interest", and notes that the last of these is not clearly defined. Until regulations explain it, businesses should not treat "public interest" as a reason to skip consent. Assume you need a clear, recorded yes from the customer.</p>
<h3>Stronger powers for NIMC</h3>
<p>NIMC now has powers to search, seize, decrypt and arrest in connection with offences under the Act. It also becomes the Root Certification Authority for the national public key infrastructure, a role previously linked to NITDA.</p>
<h3>Penalties and executive liability</h3>
<p>As summarised by legal commentators, offences under the Act carry a minimum of five years in prison, with fines reported at ₦10 million for individuals and ₦20 million for corporate bodies. The Act also reaches "responsible executives", meaning directors and senior managers may face personal liability where their organisation breaks the law. Please confirm the exact figures and wording in the gazetted Act, because summaries can simplify.</p>

<h2>Why your choice of verification vendor matters more now</h2>
<p>Most businesses do not connect to NIMC directly. They use a verification provider. In 2026 there were public allegations that some licensed Front-End Partners let unauthorised third parties use their verification access through sub-leasing. NIMC has said it is investigating its agents, and no findings have been published. Even so, lawyers reviewing the Act advise businesses to confirm that a vendor is directly accredited by NIMC and to avoid access that is sub-leased from someone else.</p>
<p>We did not find an official public list of accredited verification providers for 2026. That means the burden is on you to ask for evidence and, where in doubt, confirm with NIMC.</p>

<h2>A practical compliance checklist</h2>
<ol>
<li><strong>Map every NIN touchpoint.</strong> List where your business collects, checks, stores or shares NIN data, including partners and agents.</li>
<li><strong>Capture consent properly.</strong> Tell the customer what you will check, why, and who will process it. Record the time, method and purpose of each consent.</li>
<li><strong>Ask vendors for proof of direct accreditation.</strong> Request licence details in writing and ask plainly whether their access is their own or provided through another party.</li>
<li><strong>Collect only what you need.</strong> If a match or no-match answer is enough, do not pull and store a full identity record.</li>
<li><strong>Set retention limits.</strong> Decide how long verification results are kept and delete them when that period ends.</li>
<li><strong>Brief your leadership.</strong> Because executives can be personally exposed, make sure directors know who owns identity-data compliance.</li>
<li><strong>Watch for regulations.</strong> Assign someone to track NIMC announcements so you can adjust once implementing rules are issued.</li>
</ol>

<h2>What is still unclear</h2>
<p>Several details depend on regulations that have not yet been released, including how the public interest exception will work in practice, how accreditation will be published and how enforcement will be prioritised. Plan for the strict reading now. It is easier to relax a careful process later than to rebuild a careless one under pressure.</p>
<p>The same vendor questions are fair to ask of any provider, EaseVerifier included. Businesses that run NIN, BVN and CAC checks through the <a href="https://verify.ashlabtech.ng" target="_blank" rel="noopener noreferrer">EaseVerifier API</a> should still keep their own consent records and retention rules, because those duties sit with you.</p>

<h2>FAQ</h2>
<h3>Does the NIMC Act 2026 replace the Nigeria Data Protection Act?</h3>
<p>No. The NIMC Act deals specifically with national identity data and NIMC's role, while the Nigeria Data Protection Act 2023 covers personal data generally. A business handling NIN data should plan to meet both.</p>
<h3>If our vendor breaks the rules, are we safe?</h3>
<p>Do not assume so. You remain responsible for how you collect and use customer data, and the Act's executive liability provisions make careful vendor selection a board-level concern. Take legal advice on your specific setup.</p>
<h3>When will the implementing regulations come out?</h3>
<p>No date had been announced at the time of writing. Check nimc.gov.ng for updates.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://www.biometricupdate.com/202606/nigeria-steps-up-trusted-dpi-momentum-with-new-legislation" target="_blank" rel="noopener noreferrer">Biometric Update – June 2026</a></li>
<li><a href="https://www.kietlaw.com/blog/the-nimc-act-2026-and-what-it-means-for-nigerian-businesses" target="_blank" rel="noopener noreferrer">Kiet Law – 2026</a></li>
<li><a href="https://www.scworld.com/brief/nigeria-consolidates-digital-identity-under-nimc-with-new-law" target="_blank" rel="noopener noreferrer">SC World – 2026</a></li>
<li><a href="https://pmnewsnigeria.com/2026/09/25/nimc-faces-questions-over-nin-bvn-black-market-after-prior-warning/" target="_blank" rel="noopener noreferrer">P.M. News – 25 September 2026</a></li>
</ul>
HTML,
    ],
    [
        'title' => 'NINAuth and Consent-Based NIN Verification: A Guide for Businesses',
        'slug' => 'ninauth-consent-based-nin-verification-businesses',
        'excerpt' => 'NIMC wants NIN checks to happen only with the holder\'s explicit consent through NINAuth. Here is how to design onboarding around that.',
        'category' => 'Technical',
        'tags' => ['NINAuth', 'NIN Verification', 'KYC', 'API', 'Consent'],
        'meta_title' => 'NINAuth: Consent-Based NIN Verification Explained',
        'meta_description' => 'What NINAuth means for businesses verifying customers: consent flows, data minimisation, logging and error handling for NIN checks in Nigeria.',
        'published_at' => '2026-12-05 08:30:00',
        'content' => <<<'HTML'
<h2>Quick summary</h2>
<p>NINAuth is NIMC's authentication service for confirming a person's identity with their NIN. It was launched in May 2025 and, in September 2026, NIMC publicly pushed it as the consent-based way for organisations to verify NIN. The central rule is that the NIN holder must give explicit consent before their data is shared for KYC. NIMC positions NINAuth, available through web, API and mobile channels, as its official integration channel and as consistent with the NIMC Act 2026 and the Nigeria Data Protection Act 2023.</p>
<p>For product and engineering teams, this means consent is no longer a checkbox buried in terms and conditions. It becomes a step in the verification flow itself.</p>

<h2>What "consent-based" means in practice</h2>
<p>In older KYC setups, a business often collected a NIN, sent it to a provider and received data back, with the customer only loosely aware of what happened. A consent-based model puts the customer in the loop. The person whose NIN is being checked approves the sharing of their information, and the organisation receives only what has been approved.</p>
<p>The exact request flow, token formats and onboarding requirements are set out in NIMC's own implementation guide at <a href="https://ninauth.nimc.gov.ng" target="_blank" rel="noopener noreferrer">ninauth.nimc.gov.ng</a>. We will not guess at those technical details here. Instead, this post covers the design decisions every business needs to make, whichever channel or provider it uses.</p>

<figure><img src="/images/blog/posts/ninauth-consent-based-nin-verification-businesses-steps.png" alt="Six steps for designing a consent-first NIN verification flow" width="1096" height="1338" loading="lazy"></figure>

<h2>Designing your onboarding around consent</h2>
<h3>1. Explain before you ask</h3>
<p>Before triggering a check, tell the customer in plain words what you are verifying, why, and who will process it. A short line such as "We will confirm your NIN details with NIMC to open your account" works better than a long legal paragraph.</p>
<h3>2. Treat consent as a state, not a flag</h3>
<p>Model consent as something that can be pending, granted, declined or expired. Your system should not move a customer forward until consent is confirmed, and it should handle a decline gracefully, for example by offering another route or a manual review.</p>
<h3>3. Keep a consent record</h3>
<p>Log when consent was requested, when it was given, the purpose and the channel. If a regulator or customer ever asks, you should be able to show that each check had a lawful basis.</p>
<h3>4. Ask for the minimum</h3>
<p>Request only the fields you genuinely need. If your use case is confirming that a name and date of birth match, you may not need to store a photo or address. Less data means less risk.</p>
<h3>5. Plan for failure</h3>
<p>Networks drop, customers abandon flows and services have downtime. Build clear retry messages, timeouts and fallbacks so a failed check does not leave an account stuck in limbo.</p>
<h3>6. Set retention and deletion rules</h3>
<p>Decide how long you keep verification results and raw responses. Store the outcome you need for audit, and delete the rest on a schedule.</p>

<h2>Developer checklist</h2>
<ul>
<li>Read NIMC's implementation guide and confirm the integration route you are allowed to use.</li>
<li>Confirm whether your provider connects directly or through another party.</li>
<li>Show a clear consent screen before any check is triggered.</li>
<li>Store consent events with timestamps and purpose.</li>
<li>Encrypt identity data at rest and in transit, and restrict who can see it internally.</li>
<li>Avoid writing NINs or full responses into application logs.</li>
<li>Test decline, timeout and mismatch paths, not just the happy path.</li>
<li>Review the flow whenever NIMC publishes new guidance or regulations under the NIMC Act 2026.</li>
</ul>

<h2>A note on customer experience</h2>
<p>Some teams worry that an extra consent step will hurt conversion. In practice, a clear explanation tends to build trust, especially at a time when many Nigerians are worried about their identity data being misused. Customers are more willing to proceed when they understand what is happening and feel in control.</p>
<p>If you are building verification into your product, EaseVerifier offers NIN, BVN and CAC checks through a single API at <a href="https://verify.ashlabtech.ng" target="_blank" rel="noopener noreferrer">verify.ashlabtech.ng</a>. Whatever provider you choose, keep the consent and retention logic in your own system so you stay in control of your obligations.</p>

<h2>FAQ</h2>
<h3>Is NINAuth only for businesses?</h3>
<p>No. Individuals also use the NINAuth app, for example to download a digital NIN slip, which NIMC promoted in November 2026. Businesses use the integration channels to verify customers.</p>
<h3>Can we verify a NIN without the customer present?</h3>
<p>Under a consent-first model, you should assume the holder needs to approve the check. If you think your case falls under an exception, get legal advice before relying on it.</p>
<h3>Where do we find the official technical documentation?</h3>
<p>The implementation guide is hosted at ninauth.nimc.gov.ng. Treat it as the authority over any third-party summary, including this one.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://businessday.ng/technology/article/nimc-rolls-out-consent-based-nin-verification-amid-data-security-concerns/" target="_blank" rel="noopener noreferrer">BusinessDay – 23 September 2026</a></li>
<li><a href="https://nairametrics.com/2025/05/06/nimc-launches-nin-authentication-service-for-secure-and-seamless-verification-of-nigerians-identity" target="_blank" rel="noopener noreferrer">Nairametrics – 6 May 2025</a></li>
<li><a href="https://www.legit.ng/business-economy/technology/1739520-nimc-announces-5-easy-steps-nigerians-download-nin-slip-free-visiting-offices/" target="_blank" rel="noopener noreferrer">Legit.ng – November 2026</a></li>
<li><a href="https://www.kietlaw.com/blog/the-nimc-act-2026-and-what-it-means-for-nigerian-businesses" target="_blank" rel="noopener noreferrer">Kiet Law – 2026</a></li>
</ul>
HTML,
    ],
    [
        'title' => 'NIMC Earns ISO 27001, 22301 and 27701: What It Means, Plus PKI in 2027',
        'slug' => 'nimc-iso-27001-22301-27701-certification-pki-2027',
        'excerpt' => 'NIMC has secured three ISO certifications for security, continuity and privacy, and its national PKI is expected in January 2027. Here is what that means for you.',
        'category' => 'News',
        'tags' => ['NIMC', 'ISO 27001', 'PKI', 'Data Security'],
        'meta_title' => 'NIMC ISO Certifications and PKI Expected in 2027',
        'meta_description' => 'NIMC achieved ISO 27001, 22301 and 27701 certification. We explain each standard and what the PKI expected in January 2027 could mean for businesses.',
        'published_at' => '2026-12-11 09:40:00',
        'content' => <<<'HTML'
<h2>Quick summary</h2>
<p>In December 2026, it was reported that the National Identity Management Commission had achieved integrated certification to three international standards: ISO/IEC 27001:2022 for information security, ISO 22301:2019 for business continuity, and ISO/IEC 27701:2019 for privacy information management. The certification followed an audit carried out between April and October 2026 by the certification body MSECB. In the same report, NIMC's national public key infrastructure (PKI) was described as expected to go live in January 2027.</p>
<p>Below, we explain what each standard covers, what the certification does and does not tell you, and why the PKI matters for businesses that rely on identity checks.</p>

<h2>The three standards in plain language</h2>
<h3>ISO/IEC 27001:2022 – information security</h3>
<p>This standard sets out how an organisation should run an information security management system. In simple terms, it asks: do you know what information you hold, what could go wrong, and what controls you have in place to protect it? Certification means an independent auditor has checked that such a system exists and is being followed.</p>
<h3>ISO 22301:2019 – business continuity</h3>
<p>This one is about staying up when things go wrong. It covers how an organisation plans for and recovers from disruptions such as outages, disasters or cyber incidents. For businesses that depend on identity verification, continuity at the source matters, because downtime upstream quickly becomes downtime for everyone relying on it.</p>
<h3>ISO/IEC 27701:2019 – privacy information management</h3>
<p>This standard extends information security into privacy. It focuses on how personal data is handled, including roles, responsibilities and controls for protecting individuals' information. Given the size of the national identity database, this is a significant one.</p>

<h2>What the certification does and does not tell you</h2>
<p>Certification is a positive signal. It shows that NIMC's management systems were independently audited against recognised international benchmarks. However, it is worth being clear about its limits:</p>
<ul>
<li>It applies to NIMC and the scope that was audited. It does not certify the many agents, partners or vendors that connect to NIMC.</li>
<li>It is a statement about management systems and processes, not a guarantee that no incident will ever happen.</li>
<li>Certifications are typically subject to ongoing surveillance audits, so they need to be maintained over time.</li>
</ul>
<p>For a business, the practical takeaway is that the security of your own verification chain still depends on the provider you use and on your own handling of the data you receive.</p>

<h2>The national PKI expected in January 2027</h2>
<p>Under the NIMC Act 2026, NIMC becomes the Root Certification Authority for Nigeria's public key infrastructure, a role previously associated with NITDA. A PKI is the system of digital certificates and keys that lets parties prove who they are online and sign or verify digital documents in a trusted way.</p>
<p>The PKI is reported as expected to be operational in January 2027. Timelines for national infrastructure can move, so treat that date as an expectation rather than a fixed launch. Details on how businesses will connect, what services will be offered and what it will cost had not been published at the time of writing.</p>
<h3>Why it could matter to businesses</h3>
<ul>
<li><strong>Stronger digital trust.</strong> Certificates anchored to a national root could make it easier to confirm that a digital credential or signed document is genuine.</li>
<li><strong>Less paper.</strong> Trusted digital signatures could reduce reliance on scanned documents that are easy to alter.</li>
<li><strong>New integration work.</strong> Teams may need to update systems to accept or validate certificates once the rules are clear.</li>
</ul>

<h2>Wider context</h2>
<p>The same December report noted that Nigeria has requested an extension of its identity programme to 31 December 2027, with a target of 180 million enrolments. Earlier in 2026, the President set a goal of covering up to 95% of the population with NIN by the end of the year. Taken together, these point to a busy 2027 for the identity ecosystem.</p>

<h2>What you can do now</h2>
<ol>
<li>Ask your verification provider how it secures and logs the identity data it handles on your behalf.</li>
<li>Review your own business continuity plan for what happens if verification is unavailable for a few hours.</li>
<li>Keep an eye on nimc.gov.ng for PKI guidance and plan budget for any integration work in 2027.</li>
</ol>
<p>Businesses that verify NIN, BVN or CAC details through EaseVerifier at <a href="https://verify.ashlabtech.ng" target="_blank" rel="noopener noreferrer">verify.ashlabtech.ng</a> can follow our updates as the PKI picture becomes clearer.</p>

<h2>FAQ</h2>
<h3>Does NIMC's certification mean my data is safe with every NIN verification service?</h3>
<p>No. The certification covers NIMC's audited systems, not third parties. Vet your provider separately.</p>
<h3>Will the PKI definitely launch in January 2027?</h3>
<p>That is the reported expectation. Check official NIMC announcements for confirmed dates.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://www.biometricupdate.com/202612/nigerias-nimc-earns-three-iso-certifications-for-security-privacy-and-continuity" target="_blank" rel="noopener noreferrer">Biometric Update – 10 December 2026</a></li>
<li><a href="https://www.biometricupdate.com/202606/nigeria-steps-up-trusted-dpi-momentum-with-new-legislation" target="_blank" rel="noopener noreferrer">Biometric Update – June 2026</a></li>
<li><a href="https://www.biometricupdate.com/202609/nigerian-president-calls-for-95-digital-id-coverage-by-year-end" target="_blank" rel="noopener noreferrer">Biometric Update – September 2026</a></li>
</ul>
HTML,
    ],
    [
        'title' => 'NIN and BVN Data for ₦250? The Allegations and How to Vet Vendors',
        'slug' => 'nin-bvn-data-250-naira-allegations-vet-verification-vendors',
        'excerpt' => 'A viral video alleged NIN and BVN data was being sold for ₦250. NIMC denies any breach and is probing its agents. Here is how businesses should vet vendors.',
        'category' => 'Security',
        'tags' => ['NIN', 'BVN', 'Data Security', 'Vendor Due Diligence'],
        'meta_title' => 'NIN/BVN Data for ₦250: Facts and Vendor Checks',
        'meta_description' => 'What was alleged, what NIMC said, and a practical checklist for vetting identity verification vendors after the NIN/BVN ₦250 claims.',
        'published_at' => '2026-12-08 11:20:00',
        'content' => <<<'HTML'
<h2>Quick summary</h2>
<p>In September 2026, a video shared on X appeared to show someone offering access to NIN and BVN lookups for as little as ₦250, along with paid "training". NIMC responded that the claim was false, that the National Identity Database had not been breached, and that the video recycled a 2024 report. Separately, an earlier media report had alleged that some licensed Front-End Partners were letting unauthorised parties use their verification access through sub-leasing. NIMC said it was investigating whether its verification agents had breached their licences. As of the time of writing, no findings or arrests had been reported.</p>
<p>Everything below about wrongdoing should be read as allegation, not established fact. The useful lesson for businesses is about how you choose and monitor the vendors who handle identity checks for you.</p>

<h2>What was alleged</h2>
<ul>
<li>On 22 September 2026, a video was posted on X showing an alleged operator selling BVN and NIN access from ₦250, and offering "training" for ₦60,000.</li>
<li>A media outlet said the same individual had been exposed before.</li>
<li>In an earlier report, said to date from June 2026, the same outlet alleged that some licensed Front-End Partners allowed unauthorised third parties to use their verification tokens through sub-leasing arrangements.</li>
</ul>

<h2>What NIMC said</h2>
<ul>
<li>NIMC described the viral claim as "false and unfounded".</li>
<li>It stated that the National Identity Database had not been breached.</li>
<li>It said the video recycled a report from 2024.</li>
<li>It announced an internal investigation into whether its tokenisation verification agents had breached the terms of their licences.</li>
</ul>
<p>Some commentators have questioned NIMC's position. Without published findings, it is not possible to say who is right. What we can say is that the distinction matters. A database breach and the misuse of legitimate access by an intermediary are different problems, and the second one is where businesses have the most control.</p>

<h2>Why this matters to your business</h2>
<p>If a verification vendor is using access it does not properly hold, or is passing your customers' data through parties you have never heard of, you may be exposed. Under the NIMC Act 2026, unauthorised access to identity data carries serious penalties, and responsible executives can face personal liability. Under the Nigeria Data Protection Act, you also remain accountable for how your customers' data is processed.</p>
<p>Earlier, NIMC also required revalidation of Front-End Partner licences and security vetting of verification agents, which shows the regulator expects the chain to be clean end to end.</p>

<h2>A vendor vetting checklist</h2>
<ol>
<li><strong>Ask about accreditation directly.</strong> Is the vendor itself accredited or licensed by NIMC, or does it rely on another company's access? Get the answer in writing.</li>
<li><strong>Request evidence.</strong> Ask for licence details you can confirm with NIMC. We did not find an official public list of accredited providers for 2026, so independent confirmation is worth the effort.</li>
<li><strong>Understand the data path.</strong> Ask which parties will touch your customers' data from request to response, and where it is stored.</li>
<li><strong>Check consent handling.</strong> Does the vendor support consent-based verification, such as NINAuth, and can it help you record consent?</li>
<li><strong>Review retention.</strong> How long does the vendor keep request and response data, and can you ask for deletion?</li>
<li><strong>Look at the contract.</strong> Ensure there is a data processing agreement covering security, sub-processors, breach notification and audit rights.</li>
<li><strong>Be wary of very low prices.</strong> A price far below the market can be a sign that access is not legitimate. Ask how the pricing is possible.</li>
<li><strong>Monitor over time.</strong> Re-check vendors yearly and whenever NIMC announces changes to licensing.</li>
</ol>

<h2>What individuals can do</h2>
<p>If you suspect your NIN or BVN is being misused, contact NIMC or your bank through official channels only. Never pay anyone online who promises to "check" or "unlock" your records for you.</p>
<p>The questions in the checklist above apply to every provider, and we welcome them at EaseVerifier too. You can learn more about our NIN, BVN and CAC verification services at <a href="https://verify.ashlabtech.ng" target="_blank" rel="noopener noreferrer">verify.ashlabtech.ng</a>.</p>

<h2>FAQ</h2>
<h3>Was the national identity database hacked?</h3>
<p>NIMC says it was not. No investigation findings had been published at the time of writing.</p>
<h3>Is sub-leasing of verification access confirmed?</h3>
<p>No. It is an allegation that NIMC says it is investigating.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://pmnewsnigeria.com/2026/09/25/nimc-faces-questions-over-nin-bvn-black-market-after-prior-warning/" target="_blank" rel="noopener noreferrer">P.M. News – 25 September 2026</a></li>
<li><a href="https://brandspurng.com/2026/09/24/nimc-denies-viral-nin-data-breach-claim-says-national-identity-database-is-secure/" target="_blank" rel="noopener noreferrer">Brand Spur – 24 September 2026</a></li>
<li><a href="https://businesstimes.com.ng/2026/09/nimc-reassures-citizens-of-data-security-amid-fresh-nin-leak-rumours/" target="_blank" rel="noopener noreferrer">Business Times – September 2026</a></li>
<li><a href="https://leadership.ng/partners-verification-agents-others-to-undergo-security-vetting-nimc" target="_blank" rel="noopener noreferrer">Leadership – NIMC vetting of verification agents</a></li>
<li><a href="https://www.kietlaw.com/blog/the-nimc-act-2026-and-what-it-means-for-nigerian-businesses" target="_blank" rel="noopener noreferrer">Kiet Law – 2026</a></li>
</ul>
HTML,
    ],
    [
        'title' => 'NDPC Probe of UNILAG, Lotus Bank and Hackerbella: KYC Data Lessons',
        'slug' => 'ndpc-probe-unilag-lotus-bank-hackerbella-kyc-lessons',
        'excerpt' => 'The NDPC is probing claims that student data was used to open bank accounts. Whatever the outcome, it is a lesson in the legal basis for KYC data.',
        'category' => 'Compliance',
        'tags' => ['NDPC', 'NDPA', 'KYC', 'Lawful Basis', 'Education'],
        'meta_title' => 'NDPC Student Data Probe: KYC Lessons',
        'meta_description' => 'The NDPC is investigating UNILAG, Lotus Bank and Hackerbella over student data. Key lessons on lawful basis, DPIAs and data sharing for KYC.',
        'published_at' => '2026-12-14 10:05:00',
        'content' => <<<'HTML'
<h2>Quick summary</h2>
<p>On 14 August 2026, the Nigeria Data Protection Commission (NDPC) launched a forensic investigation into the University of Lagos, Lotus Bank and Hackerbella Ltd. The probe follows allegations that students' personal data was used to open bank accounts without a lawful basis. The investigation reportedly covers data protection impact assessments, profiling and credit scoring, automated decisions, privacy notices, data sharing, data minimisation, retention and security safeguards. No outcome had been published at the time of writing, so nothing here should be read as a finding against any of the parties.</p>
<p>Whatever the result, the case is a useful prompt for every organisation that runs or feeds into a KYC onboarding pipeline.</p>

<h2>Why this case matters beyond the three names</h2>
<p>Partnerships between schools, banks and technology firms are common. A university may want to simplify fees or issue student cards. A bank may want to reach young customers. A tech partner may build the system in between. Each step can seem reasonable on its own. The risk appears when personal data collected for one purpose, such as admission or registration, is reused for another, such as opening a bank account, without anyone checking whether the law allows it.</p>
<p>In December 2026, the NDPC also held a workshop for universities, polytechnics and law faculties at Nile University in Abuja, where it urged data minimisation and privacy by design. The direction of travel is clear: the regulator is paying attention to how institutions handle data.</p>

<h2>Lesson 1: every use of KYC data needs a lawful basis</h2>
<p>The Nigeria Data Protection Act 2023 says personal data can only be processed on a recognised lawful basis, such as consent, performance of a contract, a legal obligation, vital interests, a public task or legitimate interests. The key point is that the basis attaches to a specific purpose. Data a student gave to a school for registration does not automatically come with permission to open a bank account in their name.</p>
<p>Before using identity data, ask: what is our lawful basis for this exact use, and can we show it?</p>

<h2>Lesson 2: consent must be real</h2>
<p>If you rely on consent, it should be informed, specific and freely given. A student who must accept a bundle of terms to complete registration may not be giving free consent to a banking relationship. Separate the requests, explain each one in plain words, and let people say no without losing access to something unrelated.</p>

<h2>Lesson 3: do a DPIA before you launch</h2>
<p>A data protection impact assessment forces you to think through risks before a product goes live. It is particularly important where a project involves large numbers of people, young people, profiling, credit decisions or sharing between organisations. All of these are reportedly within the scope of the NDPC's probe.</p>

<h2>Lesson 4: put data sharing on paper</h2>
<p>When data moves between organisations, each party should know its role, what it can do with the data, how long it can keep it and how it must protect it. A written data-sharing or processing agreement is the basic tool. Without one, it is hard to show who was responsible for what.</p>

<h2>Lesson 5: minimise and set retention</h2>
<p>Collect only what you need for the stated purpose and delete it when that purpose is complete. Large stores of identity data kept "just in case" increase both risk and regulatory exposure.</p>

<h2>A quick self-check for KYC pipelines</h2>
<ul>
<li>Have we documented the lawful basis for each purpose we use identity data for?</li>
<li>If we rely on consent, is it separate, specific and recorded?</li>
<li>Have we completed a DPIA for any project involving profiling, credit scoring or large groups?</li>
<li>Do we have signed agreements with every partner that sends or receives the data?</li>
<li>Are privacy notices clear about who gets the data and why?</li>
<li>Do we have and follow a retention schedule?</li>
<li>Does every automated decision have a route for human review?</li>
</ul>
<p>When you run NIN, BVN or CAC checks through a provider such as EaseVerifier at <a href="https://verify.ashlabtech.ng" target="_blank" rel="noopener noreferrer">verify.ashlabtech.ng</a>, the provider performs the check, but deciding whether you are entitled to make it remains your responsibility.</p>

<h2>FAQ</h2>
<h3>Has the NDPC found any of the parties liable?</h3>
<p>No outcome had been published at the time of writing. Check <a href="https://ndpc.gov.ng" target="_blank" rel="noopener noreferrer">ndpc.gov.ng</a> for official updates.</p>
<h3>Does this only affect universities and banks?</h3>
<p>No. Any organisation that collects identity data for one reason and wants to use it for another faces the same question about lawful basis.</p>

<h2>Sources</h2>
<ul>
<li><a href="https://bankingwith.com/articles/ndpc-launches-forensic-probe-into/" target="_blank" rel="noopener noreferrer">BankingWith (citing Punch) – August 2026</a></li>
<li><a href="https://www.digitaleconomymag.com/2026/12/ndpc-urges-nigerian-universities-to-strengthen-data-protection-practices/" target="_blank" rel="noopener noreferrer">Digital Economy Mag – December 2026</a></li>
<li><a href="https://x.com/ndpcngr/status/2133195413372969059" target="_blank" rel="noopener noreferrer">NDPC on X – December 2026</a></li>
</ul>
HTML,
    ],
];
