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

        'books' => [
            'title'       => 'Books',
            'url'         => '/books',
            'icon'        => 'fa-book',
            'description' => 'The free book library. Books themselves are added in Admin → Books.',
            'sections'    => [
                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'Books', 'max' => 60],
                    ],
                ],
                'intro' => [
                    'label'  => 'Introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text above the books.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Free study library', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'Books our mentors recommend', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'recommend', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 500,
                                        'default' => 'Standard textbooks and review books for basic subjects and clinical dentistry. Each book opens in Google Drive, where you can read or download it.'],
                        'show_search' => ['type' => 'switch', 'label' => 'Show the search box', 'default' => true],
                    ],
                ],
                'request' => [
                    'label'  => 'Book request',
                    'icon'   => 'fa-question-circle',
                    'toggle' => true,
                    'help'   => 'A box at the end of the page inviting students to ask for a book.',
                    'fields' => [
                        'heading'     => ['type' => 'text', 'label' => 'Heading', 'default' => 'Looking for a book that isn’t here?', 'max' => 100],
                        'text'        => ['type' => 'textarea', 'label' => 'Text', 'max' => 300, 'default' => 'Send us its name and we’ll try to add it to the library.'],
                        'button_text' => ['type' => 'text', 'label' => 'Button text', 'default' => 'Request a book', 'max' => 40],
                        'button_link' => ['type' => 'text', 'label' => 'Button link', 'default' => '/contact', 'max' => 255],
                    ],
                ],
            ],
        ],

        'notices' => [
            'title'       => 'Notices',
            'url'         => '/notices',
            'icon'        => 'fa-bell',
            'description' => 'Notices for students’ courses. The notices themselves are added in Admin → Notice.',
            'sections'    => [
                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'Notices', 'max' => 60],
                    ],
                ],
                'intro' => [
                    'label'  => 'Introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'Shown to logged-in students above their notices.',
                    'fields' => [
                        'eyebrow' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Your notice board', 'max' => 40],
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Updates from your courses', 'max' => 120],
                        'text'    => ['type' => 'textarea', 'label' => 'Text', 'max' => 400,
                                      'default' => 'Class schedules, live class links, exams and other news for the courses you are enrolled in. New notices are marked until you open them.'],
                    ],
                ],
                'guest' => [
                    'label'  => 'Not logged in',
                    'icon'   => 'fa-sign-in-alt',
                    'help'   => 'Notices belong to courses, so visitors who are not logged in see this message instead.',
                    'fields' => [
                        'heading'       => ['type' => 'text', 'label' => 'Heading', 'default' => 'Log in to see your notices', 'max' => 100],
                        'text'          => ['type' => 'textarea', 'label' => 'Text', 'max' => 300,
                                            'default' => 'Notices are posted for each course. Log in with your student account to see the ones for your courses.'],
                        'login_text'    => ['type' => 'text', 'label' => 'Log in button text', 'default' => 'Log in', 'max' => 40],
                        'register_text' => ['type' => 'text', 'label' => 'Register button text', 'default' => 'Create an account', 'max' => 40],
                    ],
                ],
                'empty' => [
                    'label'  => 'No notices',
                    'icon'   => 'fa-inbox',
                    'help'   => 'Shown to a logged-in student who has no notices (for example, not enrolled in any course yet).',
                    'fields' => [
                        'heading'     => ['type' => 'text', 'label' => 'Heading', 'default' => 'No notices yet', 'max' => 100],
                        'text'        => ['type' => 'textarea', 'label' => 'Text', 'max' => 300,
                                          'default' => 'Notices appear here once you are enrolled in a course and its team posts an update.'],
                        'button_text' => ['type' => 'text', 'label' => 'Button text', 'default' => 'Browse courses', 'max' => 40],
                        'button_link' => ['type' => 'text', 'label' => 'Button link', 'default' => '/batches', 'max' => 255],
                    ],
                ],
            ],
        ],

        'contact' => [
            'title'       => 'Contact',
            'url'         => '/contact',
            'icon'        => 'fa-envelope',
            'description' => 'Address, phone numbers, the message form and the map. Messages arrive in CMS → Messages.',
            'sections'    => [
                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'Contact us', 'max' => 60],
                    ],
                ],
                'intro' => [
                    'label'  => 'Introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text at the top of the page.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Get in touch', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'We’re here to help', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'help', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 400,
                                        'default' => 'Questions about a course, enrolment or payment? Message us on WhatsApp for the quickest reply, send us a message below, or visit our office.'],
                    ],
                ],
                'details' => [
                    'label'  => 'Contact details',
                    'icon'   => 'fa-address-card',
                    'help'   => 'The cards with your address, numbers and email. An empty field hides its card.',
                    'fields' => [
                        'office'   => ['type' => 'text', 'label' => 'Office name', 'default' => 'Pure Basic', 'max' => 80],
                        'address'  => ['type' => 'lines', 'label' => 'Address', 'max_items' => 8, 'hint' => 'One line each.',
                                       'default' => ['RH Home Center, 1st Floor, Room 108-109', 'Beside Asia Pacific University', 'Opposite Green Super Market', 'Green Road, Dhaka']],
                        'whatsapp' => ['type' => 'lines', 'label' => 'WhatsApp numbers', 'max_items' => 4, 'hint' => 'One per line, with country code, e.g. +8801673652555.',
                                       'default' => ['+8801673652555', '+8801638885050']],
                        'email'    => ['type' => 'text', 'label' => 'Email', 'default' => '', 'max' => 120,
                                       'hint' => 'Leave empty to use the email from CMS → Site Settings.'],
                        'hours'    => ['type' => 'text', 'label' => 'Office hours', 'default' => '', 'max' => 120,
                                       'hint' => 'For example “Saturday to Thursday, 10 AM to 8 PM”. Leave empty to hide.'],
                    ],
                ],
                'form' => [
                    'label'  => 'Message form',
                    'icon'   => 'fa-paper-plane',
                    'toggle' => true,
                    'help'   => 'Messages sent with this form arrive in CMS → Messages.',
                    'fields' => [
                        'heading'     => ['type' => 'text', 'label' => 'Heading', 'default' => 'Send us a message', 'max' => 100],
                        'text'        => ['type' => 'textarea', 'label' => 'Text', 'max' => 300, 'default' => 'Leave your phone number or email and we’ll get back to you.'],
                        'button_text' => ['type' => 'text', 'label' => 'Button text', 'default' => 'Send message', 'max' => 40],
                        'success'     => ['type' => 'text', 'label' => 'Message after sending', 'default' => 'Thank you! Your message has been sent. We’ll get back to you soon.', 'max' => 200],
                    ],
                ],
                'map' => [
                    'label'  => 'Map',
                    'icon'   => 'fa-map-marked-alt',
                    'toggle' => true,
                    'help'   => 'A Google map of your office.',
                    'fields' => [
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Find our office', 'max' => 100],
                        'embed'   => ['type' => 'textarea', 'label' => 'Google Maps embed link', 'max' => 2000,
                                      'hint' => 'In Google Maps: Share → Embed a map → copy the address inside src="…" (it starts with https://www.google.com/maps/embed).',
                                      'default' => 'https://www.google.com/maps/embed?pb=!1m14!1m8!1m3!1d1290.8908468430811!2d90.35912356698203!3d23.776223125699996!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3755b8a386403aa5%3A0xb63766ad4b92bad6!2s74%2C%20R%20H%20Home%20Centre%2C%20B%2F1%20Green%20Rd%2C%20Dhaka%201215!5e0!3m2!1sen!2sbd!4v1678276726744!5m2!1sen!2sbd'],
                    ],
                ],
            ],
        ],
        'mentors' => [
            'title'       => 'Mentors',
            'url'         => '/mentors',
            'icon'        => 'fa-chalkboard-teacher',
            'description' => 'The mentors page. Mentors themselves are added in Admin → Mentors; the founder comes from the About us page.',
            'sections'    => [
                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'Our mentors', 'max' => 60],
                    ],
                ],
                'intro' => [
                    'label'  => 'Introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text above the mentors.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Learn from the best', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'Mentors who have been where you are going', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'Mentors', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 500,
                                        'default' => 'Our mentors are dental surgeons and post-graduate trainees from the country’s leading hospitals. They teach the way they studied: basics first, then exam practice.'],
                    ],
                ],
                'founder' => [
                    'label'  => 'Founder',
                    'icon'   => 'fa-user-tie',
                    'toggle' => true,
                    'help'   => 'Shows the founder from About us → Founder (photo, name and qualifications are edited there).',
                    'fields' => [
                        'heading' => ['type' => 'text', 'label' => 'Small label', 'default' => 'Founder', 'max' => 40],
                    ],
                ],
                'callout' => [
                    'label'  => 'Help box',
                    'icon'   => 'fa-question-circle',
                    'toggle' => true,
                    'help'   => 'A box at the end of the page with a button.',
                    'fields' => [
                        'heading'     => ['type' => 'text', 'label' => 'Heading', 'default' => 'Want to learn with them?', 'max' => 100],
                        'text'        => ['type' => 'textarea', 'label' => 'Text', 'max' => 300, 'default' => 'Browse the running batches and join the one that fits your exam.'],
                        'button_text' => ['type' => 'text', 'label' => 'Button text', 'default' => 'See courses', 'max' => 40],
                        'button_link' => ['type' => 'text', 'label' => 'Button link', 'default' => '/batches', 'max' => 255],
                    ],
                ],
            ],
        ],

        'help' => [
            'title'       => 'Help & tutorials',
            'url'         => '/help',
            'icon'        => 'fa-life-ring',
            'description' => 'Video tutorials and common questions. Videos and questions are added in Admin → Help.',
            'sections'    => [
                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'Help & tutorials', 'max' => 60],
                    ],
                ],
                'intro' => [
                    'label'  => 'Introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text above the videos.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Help centre', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'How to use Pure Basic', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'Pure Basic', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 500,
                                        'default' => 'Short videos that show how to watch lectures, sit exams and get the most from your course.'],
                    ],
                ],
                'faq' => [
                    'label'  => 'Questions',
                    'icon'   => 'fa-question',
                    'toggle' => true,
                    'help'   => 'Questions are help items that are not marked as a tutorial in Admin → Help.',
                    'fields' => [
                        'heading' => ['type' => 'text', 'label' => 'Heading', 'default' => 'Common questions', 'max' => 100],
                    ],
                ],
                'callout' => [
                    'label'  => 'Help box',
                    'icon'   => 'fa-question-circle',
                    'toggle' => true,
                    'help'   => 'A box at the end of the page with a button.',
                    'fields' => [
                        'heading'     => ['type' => 'text', 'label' => 'Heading', 'default' => 'Still need help?', 'max' => 100],
                        'text'        => ['type' => 'textarea', 'label' => 'Text', 'max' => 300, 'default' => 'Message us on WhatsApp or send us a message. We usually reply within a few hours.'],
                        'button_text' => ['type' => 'text', 'label' => 'Button text', 'default' => 'Contact us', 'max' => 40],
                        'button_link' => ['type' => 'text', 'label' => 'Button link', 'default' => '/contact', 'max' => 255],
                    ],
                ],
            ],
        ],

        'news' => [
            'title'       => 'News',
            'url'         => '/news',
            'icon'        => 'fa-newspaper',
            'description' => 'Links to official notice boards (BSMMU, BCPS, BCS).',
            'sections'    => [
                'banner' => [
                    'label'  => 'Page banner',
                    'icon'   => 'fa-heading',
                    'help'   => 'The title at the top of the page, above the breadcrumb.',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Page title', 'default' => 'News', 'max' => 60],
                    ],
                ],
                'intro' => [
                    'label'  => 'Introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text above the links.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Official notices', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'Exam news from official sources', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'official', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 500,
                                        'default' => 'Circulars, exam dates and results are published on these official notice boards. Check them regularly so you never miss a deadline.'],
                    ],
                ],
                'sources' => [
                    'label'  => 'Notice boards',
                    'icon'   => 'fa-link',
                    'help'   => 'Each card opens the notice board in a new tab.',
                    'fields' => [
                        'source1_name' => ['type' => 'text', 'label' => 'Source 1: name', 'default' => 'BSMMU', 'max' => 60],
                        'source1_text' => ['type' => 'textarea', 'label' => 'Source 1: text', 'max' => 250, 'default' => 'Academic notices from Bangabandhu Sheikh Mujib Medical University: residency, MS, MD and admission news.'],
                        'source1_url'  => ['type' => 'text', 'label' => 'Source 1: link', 'max' => 500, 'default' => 'https://bsmmu.edu.bd/notice-category/1/academic'],
                        'source2_name' => ['type' => 'text', 'label' => 'Source 2: name', 'default' => 'BCPS', 'max' => 60],
                        'source2_text' => ['type' => 'textarea', 'label' => 'Source 2: text', 'max' => 250, 'default' => 'Notices from the Bangladesh College of Physicians and Surgeons: FCPS and MCPS exam dates and results.'],
                        'source2_url'  => ['type' => 'text', 'label' => 'Source 2: link', 'max' => 500, 'default' => 'https://www.bcps.edu.bd/notice.php'],
                        'source3_name' => ['type' => 'text', 'label' => 'Source 3: name', 'default' => 'BCS', 'max' => 60],
                        'source3_text' => ['type' => 'textarea', 'label' => 'Source 3: text', 'max' => 250, 'default' => 'BCS exam notices from the Bangladesh Public Service Commission.'],
                        'source3_url'  => ['type' => 'text', 'label' => 'Source 3: link', 'max' => 500, 'default' => 'http://www.bpsc.gov.bd/site/view/psc_exam/BCS%20Examination/%E0%A6%AC%E0%A6%BF%E0%A6%B8%E0%A6%BF%E0%A6%8F%E0%A6%B8-%E0%A6%AA%E0%A6%B0%E0%A7%80%E0%A6%95%E0%A7%8D%E0%A6%B7%E0%A6%BE'],
                        'source4_name' => ['type' => 'text', 'label' => 'Source 4: name', 'default' => '', 'max' => 60, 'hint' => 'Leave the name empty to hide this source.'],
                        'source4_text' => ['type' => 'textarea', 'label' => 'Source 4: text', 'max' => 250, 'default' => ''],
                        'source4_url'  => ['type' => 'text', 'label' => 'Source 4: link', 'max' => 500, 'default' => ''],
                    ],
                ],
            ],
        ],

        'free-learning' => [
            'title'       => 'Free learning',
            'url'         => '/student/free_lecture',
            'icon'        => 'fa-gift',
            'description' => 'The free lectures and free exams pages. Lectures and exams are marked free in the lecture and exam admin.',
            'sections'    => [
                'lectures' => [
                    'label'  => 'Free lectures: introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text on the free lectures page.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Free lectures', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'Start learning today, for free', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'free', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 500,
                                        'default' => 'Watch selected lectures from our courses without paying. Pick your track to see the subjects.'],
                    ],
                ],
                'exams' => [
                    'label'  => 'Free exams: introduction',
                    'icon'   => 'fa-align-left',
                    'help'   => 'The heading and text on the free exams page.',
                    'fields' => [
                        'eyebrow'   => ['type' => 'text', 'label' => 'Small label', 'default' => 'Free exams', 'max' => 40],
                        'heading'   => ['type' => 'text', 'label' => 'Heading', 'default' => 'Test yourself with free model tests', 'max' => 120],
                        'highlight' => ['type' => 'text', 'label' => 'Highlighted word', 'default' => 'free', 'max' => 30,
                                        'hint' => 'A word from the heading to show in a cyan box. Leave empty for none.'],
                        'text'      => ['type' => 'textarea', 'label' => 'Text', 'max' => 500,
                                        'default' => 'Sit real model tests in the same format as the exam and see where you stand.'],
                    ],
                ],
                'tracks' => [
                    'label'  => 'Tracks',
                    'icon'   => 'fa-th-large',
                    'help'   => 'The three cards on both pages.',
                    'fields' => [
                        'medicine_title' => ['type' => 'text', 'label' => 'Medicine: title', 'default' => 'Medicine', 'max' => 40],
                        'medicine_text'  => ['type' => 'textarea', 'label' => 'Medicine: text', 'max' => 200, 'default' => 'Lectures for MBBS graduates preparing for post-graduation and residency exams.'],
                        'dentistry_title' => ['type' => 'text', 'label' => 'Dentistry: title', 'default' => 'Dentistry', 'max' => 40],
                        'dentistry_text'  => ['type' => 'textarea', 'label' => 'Dentistry: text', 'max' => 200, 'default' => 'Lectures for BDS graduates preparing for FCPS, MS and MD in dentistry.'],
                        'bcs_title' => ['type' => 'text', 'label' => 'BCS: title', 'default' => 'BCS', 'max' => 40],
                        'bcs_text'  => ['type' => 'textarea', 'label' => 'BCS: text', 'max' => 200, 'default' => 'Lectures for doctors preparing for the BCS (Health) exam.'],
                    ],
                ],
            ],
        ],
    ],
];
