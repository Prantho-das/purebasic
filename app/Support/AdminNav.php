<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Admin sidebar, grouped by job. One list drives the sidebar, the active highlight and the
 * page title in the top bar. "match" holds Request::is() patterns for the pages that belong
 * to an item (its list, add and edit pages); the first match wins.
 */
class AdminNav
{
    public static function groups()
    {
        return [
            ['label' => null, 'items' => [
                ['title' => 'Dashboard', 'icon' => 'fa-th-large', 'url' => url('/admin'), 'match' => ['admin']],
            ]],
            ['label' => 'Students', 'items' => [
                ['title' => 'Students', 'icon' => 'fa-user-graduate', 'url' => url('/admin/student_info'),
                    'match' => ['admin/student_info*', 'admin/find-student*', 'admin/profile/user/*', 'admin/updateProfile/*', 'admin/payment/user/*', 'admin/lecture/user/*', 'admin/live_class/user/*', 'admin/discussion/user/*', 'admin/exam/user/*', 'admin/modeltest/user/*', 'admin/all/student', 'admin/search*']],
                ['title' => 'Enrolments', 'icon' => 'fa-user-check', 'url' => url('/admin/batch_student'), 'match' => ['admin/batch_student*', 'admin/get_batch_student*']],
                ['title' => 'Payments', 'icon' => 'fa-receipt', 'url' => url('/admin/payment'), 'match' => ['admin/payment', 'admin/payment/report*', 'admin/paid/member*', 'admin/due/member*']],
                ['title' => 'Outstanding dues', 'icon' => 'fa-hand-holding-usd', 'url' => url('/admin/dues'), 'match' => ['admin/dues*']],
                ['title' => 'Renewal history', 'icon' => 'fa-history', 'url' => url('/admin/payment_history'), 'match' => ['admin/payment_history*']],
                ['title' => 'Phone lists', 'icon' => 'fa-phone', 'url' => url('/admin/mobile_info'), 'match' => ['admin/mobile_info*', 'admin/whatsapp_info*']],
            ]],
            ['label' => 'Courses', 'items' => [
                ['title' => 'Batches', 'icon' => 'fa-layer-group', 'url' => url('/admin/addmition/batch'), 'match' => ['admin/addmition/*', 'admin/addmition']],
                ['title' => 'Course cards', 'icon' => 'fa-id-card', 'url' => url('/admin/batchPackage'), 'match' => ['admin/batchPackage*']],
                ['title' => 'Durations & fees', 'icon' => 'fa-clock', 'url' => url('/admin/admission/showbatchduration'), 'match' => ['admin/admission/*']],
                ['title' => 'Categories', 'icon' => 'fa-tags', 'url' => url('/admin/batch-categories'), 'match' => ['admin/batch-categories*']],
            ]],
            ['label' => 'Learning', 'items' => [
                ['title' => 'Subjects', 'icon' => 'fa-book', 'url' => url('/admin/all/subject'), 'match' => ['admin/*/subject*', 'admin/show/modeltests/*']],
                ['title' => 'Chapters', 'icon' => 'fa-list-ol', 'url' => url('/admin/chapter/create'), 'match' => ['admin/chapter/*']],
                ['title' => 'Lectures', 'icon' => 'fa-play-circle', 'url' => url('/admin/lecture-sheet'), 'match' => ['admin/*lecture-sheet*', 'admin/edit/lecturesheetupdate*', 'admin/update/youtubevideoid*']],
                ['title' => 'Exams', 'icon' => 'fa-clipboard-check', 'url' => url('/admin/all/model'), 'match' => ['admin/*/model*', 'admin/*/modeltest*', 'admin/questions/*', 'admin/*/questions*', 'admin/*/option*', 'admin/addQuestionsToTest*', 'admin/*/exam*']],
                ['title' => 'Question bank', 'icon' => 'fa-database', 'url' => url('/admin/question_bank'), 'match' => ['admin/question_bank*', 'admin/*question_bank*']],
                ['title' => 'Results', 'icon' => 'fa-poll', 'url' => url('/admin/student/result'), 'match' => ['admin/student/*result*', 'admin/exam-wise-result*', 'admin/result/*']],
            ]],
            ['label' => 'Website', 'items' => [
                ['title' => 'Website content', 'icon' => 'fa-globe', 'url' => url('/admin/cms'),
                    'match' => ['admin/cms*', 'admin/sections*', 'admin/menus*', 'admin/pages*', 'admin/messages*', 'admin/*mentor*', 'admin/*review*', 'admin/locations*', 'admin/social-media*', 'admin/site-settings*', 'admin/subscribers*']],
                ['title' => 'Notices', 'icon' => 'fa-bullhorn', 'url' => url('/admin/all/notice'), 'match' => ['admin/*/notice*']],
                ['title' => 'Banners', 'icon' => 'fa-image', 'url' => url('/admin/banner'), 'match' => ['admin/banner*']],
                ['title' => 'Gallery', 'icon' => 'fa-images', 'url' => url('/admin/all/photos'), 'match' => ['admin/*/photos*']],
                ['title' => 'Books', 'icon' => 'fa-book-open', 'url' => url('/admin/all/books'), 'match' => ['admin/*/book*']],
                ['title' => 'Downloads', 'icon' => 'fa-download', 'url' => url('/admin/books'), 'match' => ['admin/books*']],
                ['title' => 'Help videos', 'icon' => 'fa-question-circle', 'url' => url('/admin/help'), 'match' => ['admin/help*']],
            ]],
            ['label' => 'Reports', 'items' => [
                ['title' => 'Student summary', 'icon' => 'fa-chart-bar', 'url' => url('/admin/report/summary'), 'match' => ['admin/report/*']],
                ['title' => 'Analytics', 'icon' => 'fa-chart-line', 'url' => url('/admin/analytics'), 'match' => ['admin/analytics*']],
            ]],
            ['label' => 'Settings', 'items' => [
                ['title' => 'Admin users', 'icon' => 'fa-user-shield', 'url' => url('/admin/all/user'), 'match' => ['admin/*/user', 'admin/*/user/*', 'admin/create/user']],
            ]],
        ];
    }

    /** The item for the current page, or null. */
    public static function current(Request $request)
    {
        foreach (self::groups() as $group) {
            foreach ($group['items'] as $item) {
                if ($request->is(...$item['match'])) {
                    return $item;
                }
            }
        }
        return null;
    }
}
