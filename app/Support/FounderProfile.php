<?php

namespace App\Support;

/**
 * The founder's profile on About us → Founder (and the Mentors page), from his 2026 CV.
 * Used as the section's defaults (config/site_pages.php) and by the migration that put it on the live site.
 * Admins edit it in Admin → CMS → Pages → About us → Founder.
 */
class FounderProfile
{
    const NAME = 'Dr. Sarwer Jamal Biplob';

    const ROLE = 'Founder & Mentor · Oral & Maxillofacial Surgeon';

    const TEXT = 'Dr. Sarwer Jamal Biplob founded Pure Basic in 2015 and still leads it: an online teaching platform for postgraduate admission, with medicine, dentistry and BCS tracks and 5,000+ registered students. '
        . 'He is an Oral & Maxillofacial Surgeon with clinical, teaching and research experience since 2015, focused on advanced implantology, TMJ and orthognathic surgery, oral medicine and maxillofacial radiology. '
        . 'A Fellow of the Global TMJ Foundation and an active member of IAOMS and AO CMF, he has trained across Asia, the Middle East and the United States.';

    const CREDENTIALS = [
        'BDS · MCPS · MS (Oral & Maxillofacial Surgery) · FTMJF',
        'Fellowship in TMJ Disorder & Management, Global TMJ Foundation (2025)',
        'MS in Oral & Maxillofacial Surgery, Bangladesh Medical University (2023)',
        'MCPS in Dental Surgery, BCPS (2021) · BDS, Chittagong Medical College (2012)',
        'Medical Officer, Oral & Maxillofacial Surgery, Bangladesh Medical University',
        'Consultant & Director, ODC Dental Center · Director & CEO, ODC Imaging',
        'Course Director, CBCT Mini Residency and Implant Mini Residency',
        'Active Member, IAOMS and AO CMF',
        '1,200+ implant procedures · 500+ TMJ cases · 5,000+ CBCT interpretations',
        '9 peer-reviewed articles and case reports · 26 international seminars',
    ];

    const REG_NO = 'BMDC Reg. No. 5379';

    /** The founder fields this profile sets (photo, headings, the quote switch and the CV file are left alone). */
    public static function fields()
    {
        return ['name' => self::NAME, 'role' => self::ROLE, 'text' => self::TEXT, 'credentials' => self::CREDENTIALS, 'reg_no' => self::REG_NO];
    }
}
