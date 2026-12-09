<?php

/*
|--------------------------------------------------------------------------
| Editable website pages (Admin → CMS → Pages)
|--------------------------------------------------------------------------
| Each page lists its sections in the order they appear on the website. Each section has fields;
| the admin form is built from this list and "default" is used until the admin saves a value.
|
| Field types:
|   text      one line                     textarea   a paragraph
|   image     uploaded picture             lines      a list, one item per line
|   cards     a fixed number of cards, each with an icon, title and text
|   number    a whole number
| A section with 'toggle' => true can be hidden from the page.
*/

return [

    // Icons offered for "cards" fields (drawn by the page as line icons).
    'icons' => [
        'cap'    => 'Graduation cap',
        'check'  => 'Checklist',
        'tooth'  => 'Tooth',
        'book'   => 'Book',
        'video'  => 'Video class',
        'users'  => 'People',
        'award'  => 'Award',
        'layers' => 'Layers',
    ],

    'pages' => [

        'about-us' => [
            'title'       => 'About us',
            'url'         => '/about_us',
            'icon'        => 'fa-info-circle',
            'description' => 'Who you are, what you offer, the founder, mentors and reviews.',
            'sections'    => [

                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'About us', 'max' => 60],
                    ],
                ],

                'intro' => [
                    'label'  => 'Who we are',
                    'icon'   => 'fa-user-friends',
                    'help'   => 'The first section: your story, key points and the numbers panel.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Who we are', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'Helping dentists prepare for post-graduation, from the basics up', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'basics', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 800,
                                        'default' => 'Pure Basic is an online learning platform for dental students and dentists in Bangladesh. We run post-graduation batches, model tests and clinical workshops, taught by experienced dental surgeons who know what these exams ask of you.'],
                        'points'    => ['type' => 'lines', 'label' => 'Key points', 'max_items' => 5, 'hint' => 'One per line, up to 5. Each gets a tick.',
                                        'default' => ['Built around FCPS, MS/MD and other dental exams', 'Taught by practising dental surgeons', 'Learn online, from anywhere, at your own pace']],
                        'show_figures' => ['type' => 'switch', 'label' => 'Show the numbers panel', 'default' => true,
                                        'hint' => 'Enrolments, courses run, courses open and mentors, counted automatically.'],
                    ],
                ],

                'why' => [
                    'label'  => 'Why choose us',
                    'icon'   => 'fa-star',
                    'toggle' => true,
                    'help'   => 'Four numbered cards about what you offer.',
                    'fields' => [
                        'eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Why Pure Basic', 'max' => 40],
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Everything you need for your preparation, in one place', 'max' => 120],
                        'cards'   => ['type' => 'cards', 'label' => 'Cards', 'count' => 4, 'default' => [
                            ['icon' => 'cap',   'title' => 'Post-graduation batches', 'text' => 'Structured live and recorded classes that take you from the basics to exam level, at your own pace.'],
                            ['icon' => 'check', 'title' => 'Exam-style model tests',  'text' => 'Model tests for FCPS, MS/MD and other dental exams, with results to show where to improve.'],
                            ['icon' => 'tooth', 'title' => 'Clinical workshops',      'text' => 'Hands-on workshops on CBCT, implants, local anaesthesia, TMJ and more for everyday practice.'],
                            ['icon' => 'book',  'title' => 'Question bank & books',   'text' => 'A question bank and study books to revise the topics that come up again and again.'],
                        ]],
                    ],
                ],

                'founder' => [
                    'label'  => 'Founder',
                    'icon'   => 'fa-user-tie',
                    'toggle' => true,
                    'help'   => 'Photo, introduction and qualifications of the founder.',
                    'fields' => [
                        'eyebrow'     => ['type' => 'text', 'label' => 'Small label', 'default' => 'Our founder', 'max' => 40],
                        'heading'     => ['type' => 'text', 'label' => 'Heading', 'default' => 'The teacher behind Pure Basic', 'max' => 120],
                        'photo'       => ['type' => 'image', 'label' => 'Photo', 'hint' => 'A portrait works best (taller than wide), at least 600 px wide. JPG, PNG or WEBP, up to 3 MB.'],
                        'name'        => ['type' => 'text', 'label' => 'Name', 'default' => 'Dr Sarwer Biplob', 'max' => 80],
                        'role'        => ['type' => 'text', 'label' => 'Role', 'default' => 'Founder & lead mentor', 'max' => 80],
                        'text'        => ['type' => 'textarea', 'label' => 'Introduction', 'max' => 800,
                                          'default' => 'Dr Sarwer Biplob founded Pure Basic to give dental students clear, well-organised teaching for their post-graduation journey, built on strong basics. He teaches alongside a team of experienced dental surgeons.'],
                        'credentials' => ['type' => 'lines', 'label' => 'Qualifications', 'max_items' => 10, 'hint' => 'One per line.',
                                          'default' => ['BDS, MCPS (Dental Surgery)', 'FCPS (Final), MS Resident (Phase B), Oral & Maxillofacial Surgery', 'MSc (Course) Craniofacial Imaging, USM', 'Member, American Academy of Oral Medicine (AAOM)', 'Medical Officer, Oral & Maxillofacial Surgery, BSMMU']],
                        'reg_no'      => ['type' => 'text', 'label' => 'Registration line', 'default' => 'BMDC Reg. No. 5379', 'max' => 80],
                        'show_quote'  => ['type' => 'switch', 'label' => 'Show a student quote about the founder', 'default' => true,
                                          'hint' => 'Picked automatically from published reviews that mention “Biplob”.'],
                    ],
                ],

                'mentors' => [
                    'label'  => 'Mentors',
                    'icon'   => 'fa-chalkboard-teacher',
                    'toggle' => true,
                    'help'   => 'Mentor cards come from CMS → Mentors.',
                    'fields' => [
                        'eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Our mentors', 'max' => 40],
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Learn from dental surgeons who have been there', 'max' => 120],
                        'count'   => ['type' => 'number', 'label' => 'How many mentors to show', 'default' => 6, 'min' => 1, 'max' => 12],
                    ],
                ],

                'reviews' => [
                    'label'  => 'Student reviews',
                    'icon'   => 'fa-comment-dots',
                    'toggle' => true,
                    'help'   => 'The newest published reviews from CMS → Reviews, in a slider.',
                    'fields' => [
                        'eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Student reviews', 'max' => 40],
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'What our students say', 'max' => 120],
                        'count'   => ['type' => 'number', 'label' => 'How many reviews to show', 'default' => 6, 'min' => 1, 'max' => 20],
                    ],
                ],

                'cta' => [
                    'label'  => 'Call to action',
                    'icon'   => 'fa-bullhorn',
                    'toggle' => true,
                    'help'   => 'The dark banner at the end of the page.',
                    'fields' => [
                        'heading'        => ['type' => 'text', 'label' => 'Heading', 'default' => 'Ready to start your preparation?', 'max' => 100],
                        'text'           => ['type' => 'textarea', 'label' => 'Text', 'max' => 300, 'default' => 'Create your account, then choose the batch, model test or workshop that fits your goal.'],
                        'primary_text'   => ['type' => 'text', 'label' => 'First button text', 'default' => 'Create your account', 'max' => 40],
                        'primary_link'   => ['type' => 'text', 'label' => 'First button link', 'default' => '/student/register', 'max' => 255],
                        'secondary_text' => ['type' => 'text', 'label' => 'Second button text', 'default' => 'Browse courses', 'max' => 40],
                        'secondary_link' => ['type' => 'text', 'label' => 'Second button link', 'default' => '/batches', 'max' => 255],
                    ],
                ],
            ],
        ],
    ],
];
