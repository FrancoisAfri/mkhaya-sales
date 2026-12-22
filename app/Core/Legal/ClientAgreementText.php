<?php

namespace App\Core\Legal;

/**
 * The wording of the Mkhaya client subscription agreement, for every Mkhaya product.
 *
 * Copied from Mkhaya Hub's ClientAgreement (main terms, Schedule 2 SLA, Schedule 3 POPIA operator terms) and given a
 * Schedule 4 for each product's field: health information for Medic, passenger transport and travel for Move, point
 * of sale and customer data for One, farming operations for Agri, sales and trade data for Sales. The same file lives in each app; each app picks its
 * own profile. Keep the copies identical — change one, copy it to the others.
 *
 * Written for South African law. The SLA and payment figures are Mkhaya's commercial choices, and the Schedule 4
 * references are a summary of the laws as they stood when written — have an attorney review the whole before relying
 * on it, and raise ClientAgreement::VERSION whenever the wording changes materially.
 */
class ClientAgreementText
{
    /** @return array<string, mixed> */
    public static function profile(string $product): array
    {
        return match ($product) {
            'medic' => self::medic(),
            'move' => self::move(),
            'one' => self::one(),
            'agri' => self::agri(),
            'sales' => self::sales(),
            default => throw new \InvalidArgumentException("No agreement profile for {$product}"),
        };
    }

    /**
     * Every section, in order: main terms, Schedule 2, Schedule 3, Schedule 4.
     *
     * @param  array<string, mixed>  $op  the provider (Mkhaya) — name, support_email, site, information_officer, officer_email
     * @param  array<string, mixed>  $p  the product profile
     * @return list<array<string, mixed>>
     */
    public static function sections(array $op, array $p, bool $fixed): array
    {
        return array_merge(self::main($op, $p, $fixed), self::sla($op, $p), self::popia($op, $p), $p['schedule4']);
    }

    private static function main(array $op, array $p, bool $fixed): array
    {
        $name = $op['name'];
        $support = $op['support_email'] ?: 'our support address';

        return [
            ['heading' => '1. This agreement', 'body' => [
                "This agreement is between {$name} (“Mkhaya”, “we”, “us”) and the {$p['client']} named in Schedule 1 (“the Client”, “you”). "
                    ."It sets out how the Client subscribes to and uses the {$p['product']} platform (“the Platform”).",
                'It is made up of these main terms, Schedule 1 (Order details), Schedule 2 (Service level agreement), Schedule 3 '
                    ."(Data protection — POPIA operator terms) and Schedule 4 ({$p['schedule4_name']}), together with the Platform terms of use "
                    ."and privacy policy published at {$op['site']}/terms and {$op['site']}/privacy. If they conflict, this order applies: "
                    .'Schedule 1, Schedule 4, Schedule 3, these main terms, Schedule 2, then the published terms.',
                'The person signing confirms that they are authorised to bind the Client. The agreement is signed electronically; under '
                    .'the Electronic Communications and Transactions Act 25 of 2002 (ECTA) an electronic signature has the same effect as a '
                    .'handwritten one, and each party may rely on a printed or PDF copy of the signed agreement as the original.',
            ]],
            ['heading' => '2. The service', 'body' => [
                "We give the Client and its authorised users a non-exclusive, non-transferable right to use the {$p['product']} modules listed in "
                    ."Schedule 1 (and any added later) for the Client's own {$p['business']}, for as long as the subscription runs.",
                'We may improve, change or replace features from time to time. We will not remove a feature the Client pays for without at '
                    .'least 30 days\' notice, and if a change materially reduces what the Client receives, the Client may end the agreement '
                    .'without any cancellation charge.',
                $p['service_note'],
                'Setup, data migration, training, custom development and integrations not included in the Client\'s plan are quoted separately.',
            ]],
            ['heading' => '3. Term, renewal and cancellation', 'body' => array_values(array_filter([
                'The agreement starts on the start date in Schedule 1. Any free trial forms part of it; if the Client cancels during the '
                    .'trial, nothing is payable.',
                $fixed
                    ? 'The Client has chosen the fixed term in Schedule 1. At the end of that term the agreement continues month to month, unless '
                        .'either party gives at least one calendar month\'s written notice before the term ends. We will remind the Client between '
                        .'40 and 80 business days before the fixed term ends, as the Consumer Protection Act requires where it applies.'
                    : 'The agreement runs month to month. Either party may end it by giving one calendar month\'s written notice; it then ends at '
                        .'the end of the following calendar month.',
                $fixed
                    ? 'If the Client ends a fixed term early (other than for our breach), the fees for the rest of the fixed term become payable. '
                        .'Where the Consumer Protection Act 68 of 2008 applies to the Client (section 14), the Client may instead cancel on 20 '
                        .'business days\' written notice, and we may charge only a reasonable cancellation penalty as that Act allows.'
                    : null,
                "Notice to cancel may be given by email to {$support} or from within the Platform.",
            ]))],
            ['heading' => '4. Fees and payment', 'body' => [
                'The Client pays the subscription fee in Schedule 1, plus VAT, monthly in advance. Invoices are payable within 7 days of the '
                    .'invoice date by debit order, EFT or card. Usage beyond what the plan includes — '.$p['usage'].' — is charged at the '
                    .'rates shown in the Platform when it is bought.',
                'We may adjust fees once a year, on the anniversary of the start date, by giving at least 30 days\' written notice. The '
                    .'increase will not exceed the annual change in the Consumer Price Index (CPI) plus 5 percentage points. During a fixed '
                    .'term, fees change only in this way.',
                'Overdue amounts carry interest at the rate published under the Prescribed Rate of Interest Act 55 of 1975, from the due date '
                    .'until paid. If an invoice is unpaid 14 days after we have given written notice, we may limit the account to read-only '
                    .'access until it is settled; the Client\'s data is never deleted for late payment while the agreement runs.',
                'Fees paid are not refunded for a partly used month, except as Schedule 2 (service credits) or the law provides. If the Client '
                    .'disputes an invoice in good faith, it pays the undisputed part and we resolve the rest together promptly.',
            ]],
            ['heading' => '5. The Client\'s responsibilities', 'list' => array_merge([
                'Keep user names and passwords secret, switch on two-factor sign-in for administrators, and remove users who leave.',
                'Be responsible for what its users do on the Platform and for the accuracy and lawfulness of the information it puts in.',
                'Use the Platform lawfully, and not to send spam, unsolicited direct marketing without the consent POPIA section 69 and ECTA '
                    .'section 45 require, harassment, malware, or anything defamatory or infringing.',
                'Not copy, resell, reverse engineer, overload, probe the security of, or build a competing product from the Platform, or let '
                    .'anyone outside the Client use it, unless we agree in writing.',
                "Follow the rules of connected services it chooses to use (for example {$p['connected']}); those services are provided by "
                    .'their owners under their own terms.',
            ], $p['responsibilities'])],
            ['heading' => '6. The Client\'s data', 'body' => [
                'The Client owns all data it or its users put into the Platform (“Client Data”). The Client gives us the right to host, copy, '
                    .'process and display Client Data only to provide, secure and support the Platform for the Client, and as Schedule 3 sets out.',
                'The Client may export its data at any time with the Platform\'s export tools. When the agreement ends, the Client has 30 days to '
                    .'export its data (read-only access, no fee). After that we delete Client Data from the live Platform within 90 days, and it '
                    .'expires from backups on their normal cycle, except where the law requires us to keep something.',
                $p['data_note'],
            ]],
            ['heading' => '7. Protection of personal information (POPIA)', 'body' => [
                'For personal information in Client Data, the Client is the responsible party and Mkhaya is its operator under the Protection of '
                    .'Personal Information Act 4 of 2013. Schedule 3 sets out our duties, and Schedule 4 the rules for '.$p['schedule4_subject'].'. '
                    .'For the Client\'s account, billing and support details, Mkhaya is the responsible party and our privacy policy applies.',
            ]],
            ['heading' => '8. Confidentiality', 'body' => [
                'Each party keeps the other\'s confidential information (including Client Data, pricing and the terms of this agreement) secret, '
                    .'uses it only for this agreement, and shares it only with staff and advisers who need it and are bound to confidentiality. '
                    .'This does not apply to information that is public, was already lawfully known, or must be disclosed by law (with notice to '
                    .'the other party where the law allows). These duties continue for three years after the agreement ends, and for Client Data '
                    .'for as long as we hold it.',
            ]],
            ['heading' => '9. Intellectual property', 'body' => [
                "The Platform, its software, designs, documentation and improvements belong to {$name} or its licensors. Nothing in this "
                    .'agreement transfers them to the Client. Reports, documents and content the Client produces with the Platform belong to the Client.',
            ]],
            ['heading' => '10. AI features', 'body' => [
                'AI features produce suggestions, drafts and summaries that can be wrong. The Client reviews AI output before relying on it or '
                    .'sending it to anyone, and remains responsible for decisions made with it. '.$p['ai_note'].' AI use is measured against the '
                    .'Client\'s monthly allowance. Client Data sent to an AI provider to answer a request is handled as Schedule 3 describes.',
            ]],
            ['heading' => '11. Warranties', 'body' => [
                'We will provide the Platform with reasonable skill and care, substantially as described in its documentation, and meet the '
                    .'service levels in Schedule 2. Apart from that and what the law does not allow us to exclude, the Platform is provided as it '
                    .'is, and we do not promise it will be free of every error or suit every purpose.',
            ]],
            ['heading' => '12. Limits of liability', 'body' => [
                'Neither party is liable for indirect or consequential loss, or for loss of profit, revenue or goodwill. Each party\'s total '
                    .'liability under this agreement in any twelve months is limited to the fees paid and payable by the Client in those twelve '
                    .'months. '.$p['liability_note'].' These limits do not apply to the Client\'s duty to pay fees, to a breach of confidentiality or '
                    .'of Schedule 3 caused by gross negligence or wilful misconduct, to fraud, or to anything the law does not allow to be limited, '
                    .'including rights under the Consumer Protection Act where it applies.',
            ]],
            ['heading' => '13. Indemnity', 'body' => [
                'The Client indemnifies Mkhaya against third-party claims and regulatory fines arising from the Client\'s unlawful use of the '
                    .'Platform, including direct marketing without consent, processing personal information without a lawful basis, or '
                    .$p['indemnity'].'. Mkhaya indemnifies the Client against third-party claims that the Platform, used as permitted, infringes '
                    .'their intellectual property.',
            ]],
            ['heading' => '14. Suspension and ending for breach', 'body' => [
                'We may suspend access straight away, and only as far as needed, if the Client\'s use threatens the security or stability of the '
                    .'Platform or breaks the law; we will tell the Client why and restore access once the cause is dealt with.',
                'Either party may end the agreement by written notice if the other materially breaches it and does not fix the breach within 20 '
                    .'business days of written notice, or if the other is placed in liquidation or business rescue (to the extent the law allows). '
                    .'Sections 6, 8, 9, 12, 13, Schedule 4 and amounts owed continue after the agreement ends.',
            ]],
            ['heading' => '15. Events beyond control', 'body' => [
                'Neither party is liable for a delay or failure caused by events beyond its reasonable control, such as natural disasters, '
                    .'national grid failures (load-shedding) that backup power cannot cover, outages of internet or cloud providers, strikes, or '
                    .'government action. The affected party tells the other promptly and does what it reasonably can to limit the effect. If such an '
                    .'event stops the service for more than 30 days in a row, either party may end the agreement without penalty.',
            ]],
            ['heading' => '16. Disputes', 'body' => [
                'The parties first try to settle any dispute between senior representatives within 10 business days of either giving written '
                    .'notice of it. If that fails, either party may go to a court with jurisdiction; the parties consent to the jurisdiction of the '
                    .'Magistrates\' Court under section 45 of the Magistrates\' Courts Act 32 of 1944. Either party may ask a court for urgent relief at any time.',
            ]],
            ['heading' => '17. General', 'body' => [
                'The parties choose the addresses in Schedule 1 (for Mkhaya: the details above) for notices and legal process. Notices by email '
                    .'are valid under ECTA once sent to the email address in Schedule 1.',
                'We may update the published terms and these terms on 30 days\' notice; a change that materially reduces the Client\'s rights '
                    .'during a fixed term applies only with the Client\'s agreement, which is given by signing the new version in the Platform. Any '
                    .'other change to this agreement must be in writing and signed by both parties.',
                'This agreement is the whole agreement on its subject. Neither party may transfer it without the other\'s written consent, '
                    .'except Mkhaya to a successor of its business with notice. A waiver or delay in enforcing a right is not a waiver of it. If a '
                    .'clause is found invalid, the rest stands. The law of the Republic of South Africa governs this agreement, and the English '
                    .'version is the binding one.',
            ]],
        ];
    }

    private static function sla(array $op, array $p): array
    {
        $support = $op['support_email'] ?: 'our support address';

        return [
            ['heading' => 'Schedule 2 — Service level agreement', 'schedule' => true, 'body' => [
                'This schedule sets out how available the Platform will be, how we respond when the Client needs help, and what the Client '
                    .'receives if we fall short. Times are South African Standard Time (SAST); business days are Monday to Friday, excluding '
                    .'South African public holidays.',
            ]],
            ['heading' => 'S2.1 Availability', 'body' => [
                'We aim for the Platform to be available 99.5% of the time in each calendar month (“Monthly Availability”), measured by our '
                    .'external monitoring of the sign-in page and core application every minute.',
                'Monthly Availability does not count: planned maintenance announced at least 48 hours ahead (no more than 8 hours a month, '
                    .'scheduled between 22:00 and 05:00 where possible); urgent security fixes; failures of the Client\'s own equipment, internet '
                    ."connection or users; outages of third-party services the Client connects (such as {$p['connected']}); and events under clause 15.",
                $p['offline_note'],
            ]],
            ['heading' => 'S2.2 Service credits', 'body' => [
                'If Monthly Availability falls below the target, the Client receives a credit on its next invoice, as a percentage of that '
                    .'month\'s subscription fee:',
            ], 'list' => [
                'Below 99.5% but at least 99.0%: 5%',
                'Below 99.0% but at least 97.0%: 10%',
                'Below 97.0%: 25%',
                "The Client claims a credit by emailing {$support} within 30 days after the month ends. Credits for a month are capped at 25% "
                    .'of that month\'s fee and are not paid out in cash.',
                'If Monthly Availability is below 97.0% in three months in a row, the Client may also end the agreement without any '
                    .'cancellation charge, by written notice within 30 days after the third month.',
            ]],
            ['heading' => 'S2.3 Support', 'body' => [
                "Support is available from the in-app help desk and by email to {$support}, from 08:00 to 17:00 on business days. "
                    .'Priority 1 incidents are worked on until resolved or a workaround is in place. The Client gives each request a priority; '
                    .'we may re-classify it using these definitions:',
            ], 'list' => [
                'Priority 1 — Critical (the Platform is down for all users, '.$p['p1'].', or there is a risk of data loss or a security breach): '
                    .'first response within 1 business hour, updates every 2 hours, target workaround within 8 business hours.',
                'Priority 2 — High (an important feature does not work and there is no workaround): first response within 4 business hours, '
                    .'target fix or workaround within 2 business days.',
                'Priority 3 — Normal (a feature works incorrectly but there is a workaround): first response within 1 business day, target fix '
                    .'within 10 business days or in the next scheduled release.',
                'Priority 4 — Questions and requests (how-to questions, suggestions, small changes): first response within 2 business days.',
            ]],
            ['heading' => 'S2.4 Backups and recovery', 'list' => [
                'Client Data is backed up at least daily and backups are kept for at least 30 days, encrypted and stored separately from the live Platform.',
                'If data is lost through our fault, we restore it to a point no more than 24 hours old (recovery point) and aim to have the '
                    .'Platform working again within 8 business hours (recovery time).',
                'Restoring data the Client itself deleted or changed is done on request where backups allow, and may be charged at our standard rates.',
            ]],
            ['heading' => 'S2.5 Security', 'list' => [
                'Data travels encrypted (TLS); passwords are stored as one-way hashes; secrets such as API keys are encrypted at rest.',
                'Each client\'s data is kept apart from other clients\' by database row-level security as well as by the application.',
                'Two-factor sign-in, role-based permissions and audit trails are available to the Client.',
                'Security updates are applied promptly; access by our staff to Client Data is limited to support the Client asked for, and logged.',
            ]],
            ['heading' => 'S2.6 Incidents', 'body' => [
                'We tell affected clients about a Priority 1 incident on the Platform\'s status notices or by email while it is happening, and '
                    .'give a short written incident report within 5 business days after it is resolved. Security compromises involving personal '
                    .'information follow Schedule 3.',
            ]],
        ];
    }

    private static function popia(array $op, array $p): array
    {
        $officer = ! empty($op['information_officer']) ? "{$op['information_officer']} ({$op['officer_email']})" : (string) ($op['officer_email'] ?? '');

        return [
            ['heading' => 'Schedule 3 — Data protection: POPIA operator terms', 'schedule' => true, 'body' => [
                'In this schedule “personal information”, “special personal information”, “processing”, “responsible party”, “operator”, '
                    .'“data subject” and “Regulator” have the meanings in the Protection of Personal Information Act 4 of 2013 (POPIA). This '
                    .'schedule is the written contract between a responsible party and its operator that section 21 of POPIA requires.',
            ]],
            ['heading' => 'S3.1 Roles and instructions', 'list' => [
                "The Client is the responsible party for personal information in Client Data (for example {$p['data_subjects']}). The Client "
                    .'decides why and how it is processed and makes sure it has a lawful basis (POPIA section 11), gives the notices section 18 '
                    .'requires, and obtains any consent needed — including for direct marketing (section 69).',
                'Mkhaya processes that personal information only as an operator: to provide the Platform, on the Client\'s instructions as given '
                    .'through this agreement, the Client\'s settings and the actions of its users, and as the law requires (section 20). We tell the '
                    .'Client if we believe an instruction breaks POPIA.',
                'Mkhaya does not sell Client Data, use it for its own marketing, or combine it with other clients\' data.',
            ]],
            ['heading' => 'S3.2 Security safeguards (section 19)', 'body' => [
                'Mkhaya maintains appropriate, reasonable technical and organisational measures to protect personal information against loss, '
                    .'damage, unauthorised destruction and unlawful access or processing, including those in Schedule 2 (S2.4 and S2.5). We '
                    .'identify foreseeable risks, keep safeguards up to date, and check regularly that they work. Everyone at Mkhaya who can '
                    .'access Client Data is bound to confidentiality.',
            ]],
            ['heading' => 'S3.3 Security compromises (section 22)', 'body' => [
                'If we have reasonable grounds to believe personal information in Client Data has been accessed or acquired by an unauthorised '
                    .'person, we notify the Client without undue delay, and in any event within 72 hours of becoming aware of it, with what we know '
                    .'about what happened, the information and data subjects affected, the likely consequences and the steps taken. We then '
                    .'co-operate with the Client so that it can notify the Information Regulator and the data subjects as section 22 requires.',
            ]],
            ['heading' => 'S3.4 Sub-operators', 'body' => [
                'The Client authorises Mkhaya to use other operators to run the Platform — such as hosting and infrastructure providers, email and '
                    .'SMS delivery services, AI model providers, and the services the Client chooses to connect. Each is bound in writing to '
                    .'protection at least as strong as this schedule, and Mkhaya remains responsible for them. A current list is available on '
                    .'request, and we give 30 days\' notice of a new sub-operator that will process Client Data; if the Client has a reasonable '
                    .'data-protection objection and we cannot resolve it, the Client may end the affected service without penalty.',
            ]],
            ['heading' => 'S3.5 Transfers outside South Africa (section 72)', 'body' => [
                'Where personal information is stored or processed outside South Africa (for example by a cloud or AI provider), Mkhaya ensures that '
                    .'the recipient is subject to a law, binding corporate rules or a binding agreement that gives an adequate level of protection '
                    .'substantially similar to POPIA, as section 72 requires. Transfers the Client itself makes from the Platform — for example to '
                    .'its own suppliers abroad — are the Client\'s responsibility.',
            ]],
            ['heading' => 'S3.6 Helping the Client', 'list' => [
                'Data subject requests: the Platform lets the Client find, export, correct and delete personal information. If a data subject '
                    .'contacts Mkhaya directly about Client Data, we pass the request to the Client and do not answer it ourselves unless the Client asks.',
                'Regulator and audits: we give the Client the information reasonably needed to show compliance with this schedule and to answer '
                    .'the Information Regulator, and we answer a reasonable written security questionnaire once a year.',
                $p['special_info'],
            ]],
            ['heading' => 'S3.7 End of processing', 'body' => [
                'When the agreement ends, Mkhaya returns Client Data through the export tools and then deletes it as clause 6 sets out, unless '
                    .'the law requires it to be kept, in which case it stays protected under this schedule until deleted.',
            ]],
            ['heading' => 'S3.8 Information officers', 'body' => array_values(array_filter([
                'Each party has its own information officer registered with the Information Regulator.',
                $officer !== '' ? "Mkhaya's information officer: {$officer}." : null,
                'The Client\'s information officer is its head (or the person it has registered), contactable through the notice details in Schedule 1.',
            ]))],
        ];
    }

    // ── The four products ────────────────────────────────────────────────────

    private static function medic(): array
    {
        return [
            'product' => 'Mkhaya Medic',
            'title' => 'Mkhaya Medic Practice Subscription Agreement',
            'client' => 'practice or billing bureau',
            'business' => 'practice (or, for a billing bureau, the practices it is mandated to work for)',
            'service_note' => 'The Platform is practice-management and record-keeping software. It is not a medical device, does not diagnose, '
                .'treat or prescribe, and does not replace the professional judgement of the Client\'s practitioners.',
            'usage' => 'such as additional AI usage, SMS and WhatsApp messages, extra users, clearing-switch transaction fees and white-label branding',
            'connected' => 'clearing switches such as MediKredit, Healthbridge and MediSwitch, medical schemes, MedPrax, pharmacies, laboratories, '
                .'WhatsApp, SMS and payment gateways',
            'responsibilities' => [
                'Make sure every practitioner using the Platform is registered with the Health Professions Council of South Africa (or the '
                    .'relevant statutory council) and acts within their scope of practice, and keep the practice number, registrations and any '
                    .'dispensing licence recorded in the Platform current.',
            ],
            'data_note' => 'Health records have legal retention periods (Schedule 4). Before the agreement ends, the Client exports its patient '
                .'records and keeps them for as long as the law requires; on request, and at our standard rates, we provide a complete archive extract.',
            'schedule4_name' => 'Health information and clinical use',
            'schedule4_subject' => 'patients\' health information',
            'ai_note' => 'AI never makes a clinical decision: summaries, coding suggestions, draft notes and letters are checked by the '
                .'responsible practitioner before they are saved, sent or used to claim.',
            'liability_note' => 'Mkhaya is not liable for clinical outcomes, for medical-scheme decisions to reject, short-pay or reverse a claim, '
                .'or for loss caused by inaccurate information entered by the Client.',
            'indemnity' => 'claims arising from the clinical care the Client provides',
            'offline_note' => 'Clearing switches and medical schemes are outside our control: when one of them is down, the Platform keeps the '
                .'claim and sends it when the switch answers again, and that time does not count against Monthly Availability.',
            'p1' => 'or no practitioner can open patient records or the diary',
            'data_subjects' => 'patients, their dependants, next of kin and guardians, practitioners, staff, medical schemes and referring providers',
            'special_info' => 'Health information is special personal information (sections 26 to 33). The Client processes it under the '
                .'authorisation in section 32 and its professional duty of confidentiality, and Schedule 4 applies.',
            'schedule4' => [
                ['heading' => 'Schedule 4 — Health information and clinical use', 'schedule' => true, 'body' => [
                    'This schedule adds to Schedule 3 for the health information the Client keeps on the Platform. It reflects the Protection of '
                        .'Personal Information Act 4 of 2013, the National Health Act 61 of 2003, the Medicines and Related Substances Act 101 of 1965, '
                        .'the Medical Schemes Act 131 of 1998 and the ethical rules of the Health Professions Council of South Africa (HPCSA).',
                ]],
                ['heading' => 'S4.1 Patient confidentiality', 'list' => [
                    'Health information may be processed only as POPIA section 32 allows — by the Client\'s practitioners and staff who are bound '
                        .'by professional or contractual confidentiality, for the patient\'s care and the administration of the practice — or with '
                        .'the patient\'s consent (section 27).',
                    'The Client keeps patient records confidential as sections 14 to 17 of the National Health Act and the HPCSA\'s confidentiality '
                        .'guidelines require, gives patients access to their own records as the law allows, and uses the Platform\'s roles and '
                        .'permissions so that each user sees only what their work needs.',
                    'Mkhaya staff never open a patient record except to fix a problem the Client reported, with the Client\'s permission, and every '
                        .'such access is logged.',
                ]],
                ['heading' => 'S4.2 Clinical responsibility', 'list' => [
                    'Every diagnosis, treatment, referral, prescription, dispensing and sick note is the decision and responsibility of the '
                        .'treating practitioner.',
                    'Alerts, reminders, drug-interaction checks, ICD-10 and NAPPI look-ups, tariff and scheme-rule checks and AI output are aids. '
                        .'They depend on reference data from third parties (such as MedPrax and the medical schemes) and on what the Client enters, '
                        .'and they can be incomplete or wrong.',
                ]],
                ['heading' => 'S4.3 Prescribing and dispensing', 'list' => [
                    'Only practitioners authorised to prescribe use the Platform to prescribe, and only within their scope. Electronic '
                        .'prescriptions carry the details the Medicines and Related Substances Act and its regulations require.',
                    'Medicine is dispensed only by a practitioner who holds a valid dispensing licence under section 22C of that Act. The '
                        .'Platform reminds the Client before a recorded licence expires and stops dispensing after it has expired, but keeping the '
                        .'licence valid and the register of scheduled substances accurate remains the Client\'s duty.',
                ]],
                ['heading' => 'S4.4 Claims and billing', 'list' => [
                    'Claims are sent under the Client\'s own practice number and clearing-switch accounts. The Client is responsible for the '
                        .'accuracy of every claim — patient and membership details, ICD-10 codes, tariff and NAPPI codes, authorisation numbers '
                        .'and amounts — and for following the Medical Schemes Act and each scheme\'s rules, including for prescribed minimum benefits.',
                    'Medical schemes and clearing switches decide whether a claim is accepted and paid. Their outages, rejections and payment '
                        .'delays are not a failure of the Platform.',
                    'Where the Client gives a billing bureau a mandate on the Platform, the bureau sees and does only what the mandate allows, '
                        .'the Client can withdraw it at any time, and the bureau acts for the Client.',
                ]],
                ['heading' => 'S4.5 Patient portal and telehealth', 'body' => [
                    'The Client decides what its patients see on the patient portal and how it uses messaging and video consultations, and '
                        .'follows the HPCSA\'s guidance on telehealth, including obtaining the patient\'s informed consent.',
                ]],
                ['heading' => 'S4.6 Keeping records', 'body' => [
                    'Health records must be kept for the periods the law and the HPCSA set (as a rule, at least six years after the record became '
                        .'dormant, longer for minors and for patients who lack capacity). The Platform keeps the Client\'s records for as long as the '
                        .'agreement runs; after it ends, clause 6 applies and keeping the exported records is the Client\'s responsibility.',
                ]],
            ],
        ];
    }

    private static function move(): array
    {
        return [
            'product' => 'Mkhaya Move',
            'title' => 'Mkhaya Move Client Subscription Agreement',
            'client' => 'travel agency, transport or shuttle operator',
            'business' => 'travel and transport business',
            'service_note' => 'The Platform is booking, dispatch and business-management software. The Client, not Mkhaya, provides the transport '
                .'and travel services it sells, and Mkhaya is not a transport operator, tour operator or travel agent.',
            'usage' => 'such as additional AI usage, SMS and WhatsApp messages, extra users, vehicles or drivers, and white-label branding',
            'connected' => 'vehicle trackers and telematics, fuel cards, airline, hotel and booking suppliers, accounting software, WhatsApp, SMS '
                .'and payment gateways',
            'responsibilities' => [
                'Hold and keep valid every operating licence, permit, accreditation and insurance its business needs, and make sure every '
                    .'driver it dispatches holds a valid driving licence and professional driving permit and every vehicle is roadworthy and licensed.',
            ],
            'data_note' => 'Passenger manifests, trip sheets and tax records have legal retention periods (Schedule 4); the Client exports and keeps '
                .'what it must keep before the agreement ends.',
            'schedule4_name' => 'Passenger transport and travel',
            'schedule4_subject' => 'passengers, travellers, drivers and vehicles',
            'ai_note' => 'AI dispatch, routing and pricing suggestions are proposals: a person at the Client decides which trip, vehicle and '
                .'driver go out, and at what price.',
            'liability_note' => 'Mkhaya is not liable for the transport and travel services the Client provides — including accidents, injuries, '
                .'delays, missed connections, lost luggage and supplier failures — or for loss caused by inaccurate information entered by the Client.',
            'indemnity' => 'claims by passengers, travellers or other road users arising from the transport and travel services the Client provides',
            'offline_note' => 'The driver app keeps working without signal and sends trips when it reconnects; mobile-network coverage is outside our control.',
            'p1' => 'or bookings cannot be taken or trips dispatched',
            'data_subjects' => 'passengers and travellers (including children), corporate clients and their bookers, drivers, guides, staff, '
                .'partner operators and suppliers',
            'special_info' => 'Children\'s information (sections 34 and 35) — for example school or tour passengers — may be processed only with '
                .'the consent of a parent or guardian or another lawful basis, and Schedule 4 applies.',
            'schedule4' => [
                ['heading' => 'Schedule 4 — Passenger transport and travel', 'schedule' => true, 'body' => [
                    'This schedule adds to the main terms and Schedule 3 for the transport and travel business the Client runs on the Platform. '
                        .'It reflects the National Land Transport Act 5 of 2009, the National Road Traffic Act 93 of 1996, the Consumer Protection '
                        .'Act 68 of 2008, the Protection of Personal Information Act 4 of 2013 and the Tourism Act 3 of 2014.',
                ]],
                ['heading' => 'S4.1 Licences, drivers and vehicles', 'list' => [
                    'The Client is the operator. It holds the operating licences and permits the National Land Transport Act requires for the '
                        .'routes and services it runs, and complies with their conditions.',
                    'Licence, permit, roadworthy, insurance and driver-document expiry dates recorded in the Platform produce reminders, and the '
                        .'Platform can stop an expired driver or vehicle from being dispatched; keeping the documents valid and the records accurate '
                        .'remains the Client\'s duty.',
                ]],
                ['heading' => 'S4.2 Safety and dispatch', 'list' => [
                    'The Client is responsible for passenger safety, driver hours and fatigue, vehicle capacity and the routes driven. The '
                        .'Platform is not an emergency service: in an emergency, drivers and passengers call the emergency services.',
                    'Live trip links, panic and incident features depend on the driver\'s phone, battery and mobile signal.',
                ]],
                ['heading' => 'S4.3 Location tracking', 'body' => [
                    'Vehicle and driver location is personal information. The Client tells its drivers, in writing, when and why they are '
                        .'tracked (POPIA section 18), tracks them only for its business — not outside working hours — and shares a trip\'s live '
                        .'location with a passenger only for that trip.',
                ]],
                ['heading' => 'S4.4 Passengers and travellers', 'list' => [
                    'The Client collects identity, passport and travel-document details only where a trip or booking needs them, and sends them '
                        .'to suppliers (airlines, hotels, border posts, partner operators) only for that booking. Transfers to suppliers outside '
                        .'South Africa are made by the Client under POPIA section 72.',
                    'For children, the Client obtains a parent\'s or guardian\'s consent and records who may collect a child.',
                ]],
                ['heading' => 'S4.5 Bookings, prices and payments', 'list' => [
                    'The Client sets its own prices, cancellation and refund rules and supplier terms, and gives travellers the information the '
                        .'Consumer Protection Act and ECTA require for bookings made online.',
                    'Mkhaya does not hold the Client\'s or its customers\' money. Card payments go through the payment gateway the Client '
                        .'connects, which handles card details under the Payment Card Industry Data Security Standard; the Platform does not store '
                        .'full card numbers.',
                    'Where the Client shares trips with partner operators on the Platform, it decides what each partner sees, and each partner '
                        .'is responsible for the trips it accepts.',
                ]],
            ],
        ];
    }

    private static function one(): array
    {
        return [
            'product' => 'Mkhaya One',
            'title' => 'Mkhaya One Client Subscription Agreement',
            'client' => 'business',
            'business' => 'business and shops',
            'service_note' => 'The Platform is point-of-sale, online-shop and business-management software. The Client sells its own goods and '
                .'services; Mkhaya is not a party to the Client\'s sales.',
            'usage' => 'such as additional AI usage, SMS and WhatsApp messages, extra users, tills or branches, and white-label branding',
            'connected' => 'card machines and payment gateways, couriers, accounting software, online marketplaces, WhatsApp and SMS',
            'responsibilities' => [
                'Make sure the prices, VAT, receipts, returns policy and promotions it sets up in the Platform are correct and lawful.',
            ],
            'data_note' => 'Sales, VAT and tax records have legal retention periods (Schedule 4); the Client exports and keeps what it must keep '
                .'before the agreement ends.',
            'schedule4_name' => 'Point of sale, online shop and customer data',
            'schedule4_subject' => 'customer data, tax records and biometric information',
            'ai_note' => 'AI forecasts, stock and price suggestions are estimates; the Client decides what to order, how to price and what to sell.',
            'liability_note' => 'Mkhaya is not liable for the Client\'s goods and services, its prices and stock, its tax returns, or for loss '
                .'caused by inaccurate information entered by the Client or by a payment provider.',
            'indemnity' => 'claims by the Client\'s customers about the goods and services the Client sells, or about biometric information the '
                .'Client processes',
            'offline_note' => 'The till keeps selling without an internet connection and sends the sales when it reconnects; card payments still '
                .'need the card machine\'s own connection.',
            'p1' => 'or the tills cannot sell',
            'data_subjects' => 'customers, loyalty members, delivery recipients, online-shop buyers, staff and suppliers',
            'special_info' => 'Biometric information (for example faces used for facial recognition) is special personal information '
                .'(sections 26 and 27) and may be processed only with the person\'s explicit consent or another lawful basis; Schedule 4 applies.',
            'schedule4' => [
                ['heading' => 'Schedule 4 — Point of sale, online shop and customer data', 'schedule' => true, 'body' => [
                    'This schedule adds to the main terms and Schedule 3 for selling on the Platform. It reflects the Value-Added Tax Act 89 of '
                        .'1991, the Tax Administration Act 28 of 2011, the Consumer Protection Act 68 of 2008, the Electronic Communications and '
                        .'Transactions Act 25 of 2002 and the Protection of Personal Information Act 4 of 2013.',
                ]],
                ['heading' => 'S4.1 Tax and records', 'list' => [
                    'The Client is responsible for its VAT registration, for its tax invoices and receipts containing what section 20 of the VAT '
                        .'Act requires, and for its returns to SARS. The Platform prints what the Client sets up.',
                    'Records must be kept for five years (Tax Administration Act section 29). The Platform keeps them while the agreement runs; '
                        .'after it ends, clause 6 applies and keeping the exported records is the Client\'s responsibility.',
                ]],
                ['heading' => 'S4.2 Payments and cash', 'list' => [
                    'Card payments are processed by the payment provider the Client connects, under the Payment Card Industry Data Security '
                        .'Standard. The Platform does not store full card numbers, and Mkhaya does not hold the Client\'s money.',
                    'Cash-ups, float and till differences are the Client\'s responsibility; the Platform records what is entered.',
                ]],
                ['heading' => 'S4.3 Selling to consumers', 'list' => [
                    'The Client charges no more than the price displayed (Consumer Protection Act section 23), honours its returns and '
                        .'warranty duties, and keeps perishable stock safe and within its dates.',
                    'For online sales the Client shows the information ECTA section 43 requires and honours the cooling-off right in section 44.',
                    'Credit, lay-bys and accounts offered to customers are the Client\'s, under the National Credit Act and the Consumer '
                        .'Protection Act where they apply.',
                ]],
                ['heading' => 'S4.4 Facial recognition and biometrics', 'list' => [
                    'Facial recognition is off until the Client switches it on. If it does, the Client: puts up clear notice at every entrance '
                        .'and till where cameras are used; enrols a customer or employee only with their explicit consent or another lawful basis '
                        .'under POPIA section 27; lets people withdraw consent and deletes their template when they do; and keeps a record of '
                        .'its lawful basis.',
                    'A match is a prompt for a person to check, not a decision. The Client does not refuse service, accuse or act against '
                        .'anyone solely on an automated match (POPIA section 71).',
                ]],
                ['heading' => 'S4.5 Loyalty and marketing', 'body' => [
                    'Loyalty programmes, receipts by email or WhatsApp and promotions are sent only with the customer\'s consent where POPIA '
                        .'section 69 requires it, and every marketing message lets the customer opt out.',
                ]],
            ],
        ];
    }

    private static function agri(): array
    {
        return [
            'product' => 'Mkhaya Agri',
            'title' => 'Mkhaya Agri Client Subscription Agreement',
            'client' => 'farming business',
            'business' => 'farming, packing and agribusiness operations',
            'service_note' => 'The Platform is farm-management and business software. Weather, yield, disease and price information it shows '
                .'are estimates and do not replace the judgement of the Client and its advisers.',
            'usage' => 'such as additional AI usage, SMS and WhatsApp messages, extra users, farms or sensors',
            'connected' => 'weather services, sensors and IoT devices, vehicle trackers, accounting software, banks, WhatsApp, SMS and payment gateways',
            'responsibilities' => [
                'Comply with the labour, health and safety, chemical, animal, water and food-safety laws that apply to its farming '
                    .'operations, as Schedule 4 describes.',
            ],
            'data_note' => 'The Client owns its farm data — production, soil, spray, sensor and yield records. Mkhaya does not sell it or share it '
                .'with buyers, input suppliers or anyone else, and uses it only in anonymised totals to keep the Platform working well.',
            'schedule4_name' => 'Farming operations',
            'schedule4_subject' => 'farm workers and farm records',
            'ai_note' => 'AI forecasts, spray and planting suggestions and disease alerts are estimates; the Client and its qualified advisers '
                .'decide what is done on the farm.',
            'liability_note' => 'Mkhaya is not liable for crop, livestock or harvest losses, weather, pests and disease, market prices, or for '
                .'loss caused by inaccurate information entered by the Client or a sensor.',
            'indemnity' => 'claims by workers, buyers or authorities arising from the Client\'s farming operations',
            'offline_note' => 'Field apps keep recording without signal and send the records when they reconnect; mobile coverage on farms is '
                .'outside our control.',
            'p1' => 'or workers cannot be clocked or harvest recorded',
            'data_subjects' => 'farm workers and their families living on the farm, seasonal workers, contractors, buyers, suppliers and visitors',
            'special_info' => 'Biometric clocking (fingerprints or faces) and workers\' health and union information are special personal '
                .'information (sections 26 and 27) and may be processed only with the worker\'s consent or another lawful basis; Schedule 4 applies.',
            'schedule4' => [
                ['heading' => 'Schedule 4 — Farming operations', 'schedule' => true, 'body' => [
                    'This schedule adds to the main terms and Schedule 3 for the farm records the Client keeps on the Platform. The Platform '
                        .'helps the Client keep records; the duties under these laws stay with the Client as employer, producer and land user.',
                ]],
                ['heading' => 'S4.1 Farm workers', 'list' => [
                    'Time and attendance, task rates, leave and payroll calculations follow the rules the Client sets up. The Client remains '
                        .'responsible, as employer, for paying at least the national minimum wage (National Minimum Wage Act 9 of 2018) and for the '
                        .'Basic Conditions of Employment Act 75 of 1997 and the sectoral determination for farm workers.',
                    'Workers are told what is recorded about them and why (POPIA section 18). Biometric clocking is used only with the '
                        .'worker\'s consent or another lawful basis, and a worker who cannot or will not use it is offered another way to clock in.',
                ]],
                ['heading' => 'S4.2 Agricultural chemicals', 'body' => [
                    'Only remedies registered under the Fertilizers, Farm Feeds, Agricultural Remedies and Stock Remedies Act 36 of 1947 are '
                        .'applied, as their labels direct. The Platform records sprays and withholding periods and warns before a block is '
                        .'harvested too soon, but those warnings depend on what is entered, and the decision to apply or harvest is the Client\'s.',
                ]],
                ['heading' => 'S4.3 Health and safety', 'body' => [
                    'The Client is responsible for health and safety on its farms under the Occupational Health and Safety Act 85 of 1993; '
                        .'inspections, incident and training records in the Platform support that duty and do not replace it.',
                ]],
                ['heading' => 'S4.4 Traceability and food safety', 'body' => [
                    'Batch, block and pallet traceability and certification records (for example GLOBALG.A.P.) are only as complete as what is '
                        .'recorded. Meeting the Agricultural Product Standards Act 119 of 1990, buyers\' requirements and certification audits is '
                        .'the Client\'s responsibility.',
                ]],
                ['heading' => 'S4.5 Animals and water', 'body' => [
                    'The Client identifies and records animals as the Animal Identification Act 6 of 2002 requires, reports controlled '
                        .'diseases under the Animal Diseases Act 35 of 1984, and uses water within the authorisations it holds under the National '
                        .'Water Act 36 of 1998.',
                ]],
            ],
        ];
    }

    private static function sales(): array
    {
        return [
            'product' => 'Mkhaya Sales',
            'title' => 'Mkhaya Sales Client Subscription Agreement',
            'client' => 'business',
            'business' => 'sales, distribution and trade-marketing operations',
            'service_note' => 'The Platform is sales-reporting and analysis software. Forecasts, targets, alerts and insights it shows are '
                .'calculated from the data the Client loads and do not replace the judgement of the Client and its advisers.',
            'usage' => 'such as additional AI usage, SMS and WhatsApp messages, extra users or report sources',
            'connected' => 'mailboxes, file repositories (SFTP and SharePoint), databases and web APIs that send sales reports, accounting '
                .'software, WhatsApp, SMS and payment gateways',
            'responsibilities' => [
                'Load only sales, stock, price and customer data it is entitled to use, and use it lawfully, as Schedule 4 describes.',
            ],
            'data_note' => 'The Client owns its sales data — the reports it loads and the targets, forecasts and dashboards made from them. '
                .'Mkhaya does not sell it or share it with retailers, distributors, competitors or anyone else, keeps it apart from every other '
                .'client\'s, and uses it only in anonymised totals to keep the Platform working well.',
            'schedule4_name' => 'Sales and trade data',
            'schedule4_subject' => 'sales and trade data and the people named in it',
            'ai_note' => 'AI answers, forecasts and insights are estimates drawn from the Client\'s own data; the Client decides what is acted on.',
            'liability_note' => 'Mkhaya is not liable for sales, margin or stock outcomes, for decisions taken on forecasts or targets, or for '
                .'loss caused by inaccurate or late reports sent by the Client, its customers or its distributors.',
            'indemnity' => 'claims by customers, distributors, retailers, employees or authorities arising from the data the Client loads or '
                .'how the Client uses it',
            'offline_note' => 'Reports that arrive late or not at all from a mailbox, repository or connected system are flagged on the '
                .'Platform; their sending systems are outside our control.',
            'p1' => 'or no sales report can be loaded or viewed',
            'data_subjects' => 'the Client\'s salespeople, merchandisers and managers, contact people at its customers, distributors and '
                .'suppliers, and its own users',
            'special_info' => 'The Platform is not meant for special personal information (sections 26 and 27) or for children\'s information, '
                .'and the Client does not load it.',
            'schedule4' => [
                ['heading' => 'Schedule 4 — Sales and trade data', 'schedule' => true, 'body' => [
                    'This schedule adds to the main terms and Schedule 3 for the sales, stock, price and customer data the Client loads on the '
                        .'Platform. The Platform reports on that data; the duties below stay with the Client.',
                ]],
                ['heading' => 'S4.1 The right to use the data', 'body' => [
                    'Sales, stock and promotion data often comes from retailers, distributors or data providers under their own trading terms or '
                        .'licences. The Client loads only data it is entitled to use, keeps to those terms, and tells Mkhaya at once if a source '
                        .'withdraws its permission, so that the data can be removed.',
                ]],
                ['heading' => 'S4.2 Competition law', 'body' => [
                    'Each client\'s data is kept separate and is never pooled or shown to another client. The Client does not use the Platform '
                        .'to exchange prices, margins, customer allocations or other competitively sensitive information with competitors, and '
                        .'remains responsible for complying with the Competition Act 89 of 1998.',
                ]],
                ['heading' => 'S4.3 Salespeople and targets', 'body' => [
                    'Targets, performance views and alerts about salespeople follow the rules the Client sets up. People are told what is '
                        .'recorded about them and why (POPIA section 18), and any commission or incentive paid from the Platform\'s figures is '
                        .'checked and paid by the Client as employer, under the Basic Conditions of Employment Act 75 of 1997 and their contracts.',
                ]],
                ['heading' => 'S4.4 Customer contacts', 'body' => [
                    'Names and contact details of people at customers, distributors and suppliers are used only for the business relationship. '
                        .'Any direct marketing to them follows POPIA section 69 and the Consumer Protection Act 68 of 2008.',
                ]],
                ['heading' => 'S4.5 Reports and shared links', 'body' => [
                    'Report emails, board packs and dashboard share links go to the people the Client chooses. The Client checks recipients '
                        .'before sharing, withdraws links that are no longer needed, and treats exported files as its own confidential records.',
                ]],
            ],
        ];
    }
}
