<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Admin sidebar, grouped by job. One list drives the sidebar, the active highlight and the
 * page title in the top bar. "match" holds Request::is() patterns for the pages that belong
 * to an item (its list, add and edit pages); the first match wins. "perm" names the permission
 * module the item's pages belong to (App\Support\AdminAccess): null = any admin, 'super' = super admin only.
 */
class AdminNav
{
    public static function groups()
    {
        return [
            ['label' => null, 'items' => [
                ['title' => 'Dashboard', 'perm' => null, 'icon' => 'fa-th-large', 'url' => url('/admin'), 'match' => ['admin']],
            ]],
            ['label' => 'Students', 'items' => [
                ['title' => 'Students', 'perm' => 'students', 'icon' => 'fa-user-graduate', 'url' => url('/admin/student_info'),
                    'match' => ['admin/student_info*', 'admin/find-student*', 'admin/profile/user/*', 'admin/updateProfile/*', 'admin/payment/user/*', 'admin/lecture/user/*', 'admin/live_class/user/*', 'admin/discussion/user/*', 'admin/exam/user/*', 'admin/modeltest/user/*', 'admin/all/student', 'admin/search*']],
                ['title' => 'Enrolments', 'perm' => 'enrolments', 'icon' => 'fa-user-check', 'url' => url('/admin/batch_student'), 'match' => ['admin/batch_student*', 'admin/get_batch_student*', 'admin/updateSubscription/*', 'admin/updateInformation/*']],
                ['title' => 'Payments', 'perm' => 'payments', 'icon' => 'fa-receipt', 'url' => url('/admin/payment'), 'match' => ['admin/payment', 'admin/payment/report*', 'admin/paid/member*', 'admin/due/member*', 'admin/payment-checks*']],
                ['title' => 'Outstanding dues', 'perm' => 'dues', 'icon' => 'fa-hand-holding-usd', 'url' => url('/admin/dues'), 'match' => ['admin/dues*']],
                ['title' => 'Renewal history', 'perm' => 'renewals', 'icon' => 'fa-history', 'url' => url('/admin/payment_history'), 'match' => ['admin/payment_history*']],
                ['title' => 'Admission forms', 'perm' => 'students', 'icon' => 'fa-file-signature', 'url' => url('/admin/admission-forms'), 'match' => ['admin/admission-forms*']],
                ['title' => 'Student devices', 'perm' => 'students', 'icon' => 'fa-mobile-alt', 'url' => url('/admin/student-devices'), 'match' => ['admin/student-devices*']],
                ['title' => 'Login code', 'perm' => 'students', 'icon' => 'fa-key', 'url' => url('/admin/login-code'), 'match' => ['admin/login-code*']],
                ['title' => 'Bulk SMS', 'perm' => 'bulk_sms', 'icon' => 'fa-sms', 'url' => url('/admin/bulk-sms'), 'match' => ['admin/bulk-sms*']],
                ['title' => 'Phone lists', 'perm' => 'phone_lists', 'icon' => 'fa-phone', 'url' => url('/admin/mobile_info'), 'match' => ['admin/mobile_info*', 'admin/whatsapp_info*']],
            ]],
            ['label' => 'Courses', 'items' => [
                ['title' => 'Batches', 'perm' => 'batches', 'icon' => 'fa-layer-group', 'url' => url('/admin/addmition/batch'), 'match' => ['admin/addmition/*', 'admin/addmition']],
                ['title' => 'Course cards', 'perm' => 'course_cards', 'icon' => 'fa-id-card', 'url' => url('/admin/batchPackage'), 'match' => ['admin/batchPackage*']],
                ['title' => 'Durations & fees', 'perm' => 'durations', 'icon' => 'fa-clock', 'url' => url('/admin/admission/showbatchduration'), 'match' => ['admin/admission/*']],
                ['title' => 'Categories', 'perm' => 'categories', 'icon' => 'fa-tags', 'url' => url('/admin/batch-categories'), 'match' => ['admin/batch-categories*']],
                ['title' => 'Course content', 'perm' => 'course_content', 'icon' => 'fa-folder-open', 'url' => url('/admin/course-content'), 'match' => ['admin/course-content*']],
                ['title' => 'Offline classes', 'perm' => 'offline_classes', 'icon' => 'fa-chalkboard-teacher', 'url' => url('/admin/offline-classes'), 'match' => ['admin/offline-classes*']],
                ['title' => 'Class schedules', 'perm' => 'schedules', 'icon' => 'fa-calendar-alt', 'url' => url('/admin/schedules'), 'match' => ['admin/schedules*']],
            ]],
            ['label' => 'Learning', 'items' => [
                ['title' => 'Subjects', 'perm' => 'subjects', 'icon' => 'fa-book', 'url' => url('/admin/all/subject'), 'match' => ['admin/*/subject*', 'admin/show/modeltests/*']],
                ['title' => 'Chapters', 'perm' => 'chapters', 'icon' => 'fa-list-ol', 'url' => url('/admin/chapter/create'), 'match' => ['admin/chapter/*']],
                ['title' => 'Lectures', 'perm' => 'lectures', 'icon' => 'fa-play-circle', 'url' => url('/admin/lecture-sheet'), 'match' => ['admin/*lecture-sheet*', 'admin/edit/lecturesheetupdate*', 'admin/update/youtubevideoid*']],
                // before Exams: its 'admin/*/questions*' would also match practice exam pages
                ['title' => 'Practice exams', 'perm' => 'practice_exams', 'icon' => 'fa-stopwatch', 'url' => url('/admin/practice-exams'), 'match' => ['admin/practice-exams*']],
                ['title' => 'Exams', 'perm' => 'exams', 'icon' => 'fa-clipboard-check', 'url' => url('/admin/all/model'), 'match' => ['admin/*/model*', 'admin/*/modeltest*', 'admin/questions/*', 'admin/*/questions*', 'admin/*/option*', 'admin/addQuestionsToTest*', 'admin/*/exam*']],
                ['title' => 'Question bank', 'perm' => 'question_bank', 'icon' => 'fa-database', 'url' => url('/admin/question_bank'), 'match' => ['admin/question_bank*', 'admin/*question_bank*']],
                ['title' => 'Results', 'perm' => 'results', 'icon' => 'fa-poll', 'url' => url('/admin/student/result'), 'match' => ['admin/student/*result*', 'admin/exam-wise-result*', 'admin/result/*']],
            ]],
            ['label' => 'Website', 'items' => [
                ['title' => 'Website content', 'perm' => 'website', 'icon' => 'fa-globe', 'url' => url('/admin/cms'),
                    'match' => ['admin/cms*', 'admin/sections*', 'admin/menus*', 'admin/mobile-nav*', 'admin/pages*', 'admin/static-pages*', 'admin/popup-notices*', 'admin/messages*', 'admin/*mentor*', 'admin/*review*', 'admin/locations*', 'admin/social-media*', 'admin/site-settings*', 'admin/subscribers*']],
                ['title' => 'Notices', 'perm' => 'notices', 'icon' => 'fa-bullhorn', 'url' => url('/admin/all/notice'), 'match' => ['admin/*/notice*']],
                ['title' => 'Banners', 'perm' => 'banners', 'icon' => 'fa-image', 'url' => url('/admin/banner'), 'match' => ['admin/banner*']],
                ['title' => 'Books', 'perm' => 'books', 'icon' => 'fa-book-open', 'url' => url('/admin/all/books'), 'match' => ['admin/*/book*']],
                ['title' => 'Downloads', 'perm' => 'downloads', 'icon' => 'fa-download', 'url' => url('/admin/books'), 'match' => ['admin/books*']],
                ['title' => 'Help videos', 'perm' => 'help', 'icon' => 'fa-question-circle', 'url' => url('/admin/help'), 'match' => ['admin/help*']],
            ]],
            ['label' => 'Reports', 'items' => [
                ['title' => 'Student summary', 'perm' => 'reports', 'icon' => 'fa-chart-bar', 'url' => url('/admin/report/summary'), 'match' => ['admin/report/*']],
                ['title' => 'Analytics', 'perm' => 'analytics', 'icon' => 'fa-chart-line', 'url' => url('/admin/analytics'), 'match' => ['admin/analytics*']],
            ]],
            ['label' => 'Settings', 'items' => [
                ['title' => 'Admin users', 'perm' => 'super', 'icon' => 'fa-user-shield', 'url' => url('/admin/all/user'),
                    'match' => ['admin/users*', 'admin/all/user', 'admin/create/user', 'admin/store/user', 'admin/view/user/*', 'admin/delete/user/*']],
                ['title' => 'Roles', 'perm' => 'super', 'icon' => 'fa-key', 'url' => url('/admin/roles'), 'match' => ['admin/roles*']],
                ['title' => 'Activity log', 'perm' => 'activity', 'icon' => 'fa-stream', 'url' => url('/admin/activity'), 'match' => ['admin/activity*']],
            ]],
        ];
    }

    /** The groups with only the items this user may open; empty groups dropped. */
    public static function visibleGroups($user)
    {
        $out = [];
        foreach (self::groups() as $group) {
            $group['items'] = array_values(array_filter($group['items'], function ($item) use ($user) {
                return AdminAccess::canSeeItem($user, $item);
            }));
            if ($group['items']) {
                $out[] = $group;
            }
        }
        return $out;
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
