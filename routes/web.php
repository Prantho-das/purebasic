<?php


//Auth::routes();//

Auth::routes(['register' => false]);

// Maintenance tools: admins only (they were open to any visitor)
Route::get('/clear-cache', function () {
    Artisan::call('cache:clear');
    return "Cache is cleared";
})->middleware(['auth', 'admin']);

// $url = \Request::url();
// $check = strstr($url,"http://");
// if($check)
// {
// 	$newUrl = str_replace("http","https",$url);
// 	header("Location:".$newUrl);
// }
Route::get('privacy-policy.html', function () {
    return view('privacy_policy');
});

Route::get('/search', 'WebsiteController@searchPage')->name('web.search');


// Rewrites every student's student_id: admins only
Route::post('updateBulkStudentID', 'StudentController@updateBulkStudentID')->middleware(['auth', 'admin']);

Route::get('/student/free_lecture', 'WebsiteController@free_lecture')->name('free_lecture');
Route::get('/student/free_exam', 'WebsiteController@free_exam')->name('free_exam');

Route::get('/contact', 'WebsiteController@contact')->name('contact');
Route::post('/contact', 'WebsiteController@contactSend')->middleware('throttle:5,10')->name('contact.send');
Route::get('/about_us', 'WebsiteController@aboutUs')->name('aboutUs');
Route::get('/news', 'WebsiteController@news')->name('news');
Route::get('/mentors', 'WebsiteController@mentors')->name('mentors');


Route::get('/free_lectures/batch/{batch_id}', 'WebsiteController@free_lectures_subjects');
Route::get('/free_lectures/batch/{batch_id}/subject/{subject_id}/chapter', 'WebsiteController@free_lectures_chapters');
Route::get('/free_lectures/batch/{batch_id}/subject/{subject_id}/chapter/{chapter_id}/classes', 'WebsiteController@free_lectures_classes');
Route::get('/free_lectures/batch/{batch_id}/class/{id}', 'WebsiteController@free_lectures_video');


Route::get('/free_exam/batch/{batch_id}/', 'WebsiteController@free_exams');


Route::get('/clinical_case/{batch_id}', 'WebsiteController@clinical_cases');
Route::get('/clinical_case/question/{id}', 'WebsiteController@clinical_case_question');
Route::post('/clinical_case/answer', 'WebsiteController@clinical_case_answer');
Route::get('/clinical_case/answer/{id}', 'WebsiteController@clinical_case_answer');



//Route::get('/student/class/{id}', 'WebsiteController@free_video')->name('free_video');


/* Clinical Case*/
Route::get('/clinical_cases_list/user/{userId}', 'WebsiteController@clinical_cases_list');




// bkash
Route::post('/bkash-create', 'BkashController@createPayment')->name('url-create');
Route::get('/bkash-callback', 'BkashController@callback')->name('url-callback');



// A lecture's uploaded video, through the signed link its page made (App\Support\LectureVideo)
Route::get('/lecture-video/{id}', 'LectureVideoController@stream')->where('id', '[0-9]+')->middleware('signed')->name('lecture.video');

// The booking pass from the confirmation SMS: opens without logging in (the link is the key)
Route::get('/offline-pass/{token}', 'OfflineBookingController@pass')->where('token', '[A-Za-z0-9]{32}')->name('offline.pass');

Route::group(['middleware' => 'membership_login'], function () {


    Route::get('/notice/{id}', 'StudentController@notice')->name('notice');
    Route::post('/notices/read-all', 'StudentController@noticesReadAll')->name('notices.readAll');
    Route::get('/lecture/user/{id}', 'StudentController@lecture')->name('student.lecture');
    Route::get('/live_class/user/{id}', 'StudentController@liveClass')->name('student.live_class');
    Route::get('/discussion/user/{id}', 'StudentController@discussion')->name('student.discussion');
    Route::get('/exam/user/{id}', 'StudentController@exam')->name('student.exam');


    Route::get('/spacialmodeltest-exam/{type}', 'WebsiteController@spacialmodeltest')->name('spacialmodeltest');
    Route::get('/exam_by_batch/{batch_id}', 'WebsiteController@examByBatch')->name('exam_by_batch');
    Route::get('/spacialmodeltest-examm/{id}', 'WebsiteController@question')->name('question');

    Route::get('/question_bank', 'WebsiteController@question_bank');
    Route::get('/question_bank_topic/{id}', 'WebsiteController@question_bank_topic');



    Route::get('/batch/{batch_id}/class/{class_id}/quiz/{quiz_id}', 'WebsiteController@quiz')->name('quiz');
    Route::get('/solve_class/{id}', 'WebsiteController@solve_class')->name('solve_class');
    Route::get('/solve_video/{modelTestId}/{questionId}', 'WebsiteController@solve_video')->name('solve_video');
    Route::get('/seeAnswerResult/{answer_id}', 'WebsiteController@seeAnswerResult');
    Route::get('/seeQuizResult/{quiz_id}', 'WebsiteController@seeQuizResult');
    Route::get('/lecture-sheeet-view', 'WebsiteController@lecture_sheeet')->name('lecture.sheeet');


    Route::post('/student/profile/update', 'StudentController@profileUp')->name('profileUp');
    Route::get('/student/profile/{id}', 'StudentController@profile')->name('profile');
    Route::get('/schedule/batch/{batch_id}', 'WebsiteController@scheduleLink')->name('scheduleLink');
    Route::get('/discussion/batch/{batch_id}', 'WebsiteController@discussionLink')->name('discussionLink');

    Route::get('/live/{batch_id}', 'WebsiteController@liveLink')->name('liveLink');

    Route::get('/student/batch/{id}/enroll', 'StudentController@batchEnroll')->name('batch_enroll');

    // Practice exams (App\Support\PracticeExams)
    Route::get('/practice-exams', 'PracticeExamController@index')->name('practice.index');
    Route::get('/practice-exams/{id}', 'PracticeExamController@show')->where('id', '[0-9]+')->name('practice.show');
    Route::post('/practice-exams/{id}/start', 'PracticeExamController@start')->where('id', '[0-9]+')->name('practice.start');
    Route::get('/practice-exams/attempt/{id}', 'PracticeExamController@attempt')->where('id', '[0-9]+')->name('practice.attempt');
    Route::post('/practice-exams/attempt/{id}/save', 'PracticeExamController@save')->where('id', '[0-9]+')->name('practice.save');
    Route::post('/practice-exams/attempt/{id}/submit', 'PracticeExamController@submit')->where('id', '[0-9]+')->name('practice.submit');
    Route::get('/practice-exams/attempt/{id}/result', 'PracticeExamController@result')->where('id', '[0-9]+')->name('practice.result');

    // Offline classes: book a seat (App\Support\OfflineClasses)
    Route::get('/offline-classes', 'OfflineBookingController@index')->name('offline.index');
    Route::post('/offline-classes/{id}/book', 'OfflineBookingController@book')->where('id', '[0-9]+')->middleware('throttle:20,10')->name('offline.book');
    Route::post('/offline-classes/booking/{id}/cancel', 'OfflineBookingController@cancel')->where('id', '[0-9]+')->name('offline.cancel');

    Route::get('/updateInfo/{userId}/{type}/{id}', 'StudentController@updateInfo')->name('updateInfo');
    Route::post('/updateInfo/{userId}/{type}/{id}', 'StudentController@postUpdateInfo')->name('postUpdateInfo');

    Route::get('/student/batch/{id}/module/{module_id}/subcategory/{subcategory_id}/enroll', 'StudentController@moduleSubcategoryEnroll');


    // old system

    Route::get('/student/batch/{id}/old_enroll', 'StudentController@old_batchEnroll')->name('old_batch_enroll');
    Route::get('/old_payment/{id}', 'StudentController@old_payment')->name('old_payment');


    Route::get('/payment_history/{id}', 'StudentController@paymentHistory')->name('paymentHistory');
    Route::get('/payment_completed', 'StudentController@paymentCompleted')->name('paymentCompleted');

    Route::get('/payment/{id}', 'StudentController@payment')->name('payment');
    Route::get('/payment/batch/{id}/module/{module_id}/subcategory/{subcategory_id}', 'StudentController@module_subcategory_payment');

    Route::get('/student/due/{id}', 'StudentController@due')->name('due');


    Route::get('/batch/{batch_id}/subjects', 'WebsiteController@subjects');
    Route::get('/batch/{batch_id}/modules', 'WebsiteController@modules');

    Route::get('/batch/{batch_id}/subject/{subject_id}/chapter', 'WebsiteController@chapters')->name('subject_chapters');

    Route::get('/batch/{batch_id}/modules/{module_id}/subcategories', 'WebsiteController@moduleSubcategories');

    Route::get('/batch/{batch_id}/subject/{subject_id}/chapter/{chapter_id}/classes', 'WebsiteController@classes')->name('chapter_classes');
    Route::get('/batch/{batch_id}/class/{id}', 'WebsiteController@lecture_video')->name('lecture_video');
    Route::get('/watch/progress/{batch_id}/{lecture_id}', 'WatchProgressController@get');
    Route::post('/watch/progress/save', 'WatchProgressController@save');
    Route::get('/batch/{batch_id}/class/{id}/note1', 'WebsiteController@note1')->name('note1');
    Route::get('/batch/{batch_id}/class/{id}/note2', 'WebsiteController@note2')->name('note2');
    Route::get('/batch/{batch_id}/class/{id}/pdf', 'WebsiteController@pdf')->name('pdf');

    Route::get('/lecture/exam/{id}', 'WebsiteController@lecture_exam')->name('lecture_exam'); //bt modificaiton

    Route::get('/student/{userId}/watch/clinical_case/{caseId}', 'WebsiteController@watch_clinical_case'); // watch clinical case


    Route::get('/student/free_class', 'WebsiteController@free_classes')->name('free_class');
    //Route::get('/student/class/{id}', 'WebsiteController@free_video')->name('free_video');
    Route::get('/my/class/{idd}', 'WebsiteController@class_info');
    Route::get('/my/chapter/{id}', 'WebsiteController@chapter');

    Route::get('/exam-point', 'WebsiteController@point')->name('point');
    Route::get('/exam/point/list/{id}', 'WebsiteController@point_list')->name('point.list');
    Route::get('/exam/point/list/fcps/{id}', 'WebsiteController@point_list_fcps');
    Route::get('/exam/point/list/ms_md_dds/{id}', 'WebsiteController@point_list_ms_md_dds');
    Route::get('/exam/point/list/discipline/{id}', 'WebsiteController@point_list_discipline');
    Route::get('/exam/point/list/discipline/{id}/{discipline}', 'WebsiteController@point_list_by_discipline');

    Route::get('/exam/result', 'WebsiteController@result')->name('result');
    Route::get('/my_exam_history/{id}', 'WebsiteController@my_exam_history')->name('my_exam_history');
    Route::get('/my_quiz_history/{id}', 'WebsiteController@my_quiz_history')->name('my_quiz_history');
    Route::get('/bookmarks/{id}', 'WebsiteController@bookmarks')->name('bookmarks');
    Route::get('/watchlist/{id}', 'WebsiteController@watch_history')->name('watch_history');

    //Route::get('/profile/{id}','WebsiteController@resultProfile')->name('result.profile'); //bt modification

    Route::get('student/profile/{id}', 'WebsiteController@studentProfile'); //bt modification


    Route::get('/view-videos/{id}', 'WebsiteController@view_video')->name('view_video');
    Route::get('/student/dashboard/{id}', 'WebsiteController@index')->name('index');
    Route::get('/application', 'WebsiteController@application')->name('application');
    Route::get('/result-sheet', 'WebsiteController@resultsheet')->name('resultsheet');
    Route::post('/student/paidmember', 'WebsiteController@paidmember')->name('paidmember');
    Route::get('/student/admission/form/show', 'WebsiteController@admissionFormShow')->name('admissionform.show'); //bt modification
    Route::post('/student/admission/form/save', 'WebsiteController@admissionFormSave')->name('admissionform.save'); //bt modification

    Route::post('/student/duePay', 'WebsiteController@duePay')->name('duePay');

    Route::get('/asked/user/{user_id}', 'StudentController@asked');

    Route::get('/ask/user/{user_id}', 'StudentController@ask');
    Route::post('/ask/user/{user_id}', 'StudentController@post_ask');

    Route::get('/user/{user_id}/question/{question_id}/edit', 'StudentController@edit_ask');
    Route::post('/user/{user_id}/question/{question_id}/edit', 'StudentController@post_edit_ask');

    Route::get('/user/{user_id}/question/{question_id}/delete', 'StudentController@delete_ask');

    Route::get('/user/{user_id}/question/{question_id}/answer', 'StudentController@answer_ask');

    Route::get('/mentor/{user_id}/question/{question_id}/answer', 'StudentController@answer_question');
    Route::post('/mentor/{user_id}/question/{question_id}/answer', 'StudentController@post_answer_question');
});

Route::get('/not_bought_package_or_approved', 'WebsiteController@not_approved_or_bought');


Route::get('/help', 'WebsiteController@help')->name('help');
Route::get('/books', 'WebsiteController@books')->name('books');
Route::get('/notices', 'WebsiteController@notices')->name('notices');

// Old home page; old bookmarks and the question bank menu now go to the real home page
Route::get('/main_page', function () { return redirect('/', 301); })->name('main_page');
Route::get('/', 'WebsiteController@home')->name('home');
Route::get('/home', 'WebsiteController@home')->name('home');
Route::get('/batches', 'WebsiteController@active_batches')->name('batches');
Route::get('/batches/category/{id}', 'WebsiteController@active_batches_by_category');


Route::get('batch_details/{batch_id}', 'WebsiteController@batch_details')->name('batch_content');


Route::get('/lecture-view/{id}', 'WebsiteController@lecture')->name('lecture');
Route::post('/problem/submit', 'WebsiteController@problem')->name('problem');
Route::post('/reply/submit', 'WebsiteController@reaply')->name('reaply');
Route::get('/student/daily-exam', 'WebsiteController@dailyExam')->name('daily.Exam');


Route::post('/answerQuestionModeltest', 'WebsiteController@answerQuestionModeltest');


//Student registration and login
Route::get('/student/login', 'StudentController@login')->name('student.login');
Route::get('/student/login/submit', 'StudentController@loginSubmit')->name('student.loginSubmit');
Route::get('/student/logout', 'StudentController@logout')->name('student.logout');

//student password verification
Route::get('/student/password/{id}/login/{method}', 'StudentController@password')->name('password');
Route::post('/student/password/verify/{id}/{method}', 'StudentController@password_verify')->name('password.verify');
Route::post('/student/login', 'StudentController@studentLogin')->name('student.login.submit');

//student Opt verification//
Route::get('/student/otp/{id}/{is_login}', 'StudentController@otp')->name('otp');
Route::post('/student/otp/verify/{id}/{is_login}', 'StudentController@otp_verify')->middleware('throttle:10,10')->name('otp.verify'); // 10 code attempts per 10 minutes

#Check Email
Route::get('/student/checkEmail/{id}', 'WebsiteController@checkMailView')->name('check_email');


Route::get('student/reset_password', 'StudentController@resetPassword')->name('reset_password');
Route::post('student/reset_otp', 'StudentController@resetOtp')->name('password_opt');
Route::get('/student/reset_otp/{id}/reset_password', 'StudentController@showResetPassword')->name('set_opt_password');
Route::post('/student/reset_otp/{id}/resend', 'StudentController@resendResetOtp')->middleware('throttle:10,10')->name('reset_otp.resend');
Route::post('/student/{id}/reset_pass_submit', 'StudentController@submitResetPass')->middleware('throttle:10,10')->name('reset_pass_submit'); // 10 code attempts per 10 minutes


Route::get('/demo/register', 'StudentController@demo_register')->name('demo.register');
Route::post('/demo/student/submit', 'StudentController@demo_insert')->name('demo.insert');
Route::get('/student/register', 'StudentController@register')->name('student.register');
Route::post('/student/register/submit', 'StudentController@register_form')->name('register.form');


//Password Reset


//admin route//
// Every legacy admin route sits in this group: signed-in admin users only.
// (Several of these controllers had no login check at all.)
Route::group(['middleware' => ['auth', 'admin']], function () {

Route::get('/admin', 'AdminController@index')->name('index');
// Login code of the office's test student account, for previewing the student area.
Route::get('/adminOtp', 'WebsiteController@adminOtp');

Route::get('/admin/student_info/', 'AdminController@studentsList');
Route::get('/admin/student_info/otps', 'AdminController@studentOtps')->name('admin.students.otps');
Route::get('/admin/mobile_info/', 'Admin\PhoneListController@index')->name('admin.phone_lists');
Route::get('/admin/whatsapp_info/', 'Admin\PhoneListController@whatsapp');


// Top-bar search: an exact student ID opens the profile, anything else lists matches.
Route::get('/admin/find-student', 'AdminController@findStudent')->name('admin.find-student');
Route::redirect('/admin/student_info_by_id', '/admin/student_info'); // old lookup pages: the top-bar search replaces them
Route::post('/admin/findUserById/', 'AdminController@legacyFind');

Route::redirect('/admin/student_info_by_mobile', '/admin/student_info');
Route::post('/admin/findUserByMobile/', 'AdminController@legacyFind');

Route::redirect('/admin/student_info_by_name', '/admin/student_info');
Route::post('/admin/findUserByName/', 'AdminController@legacyFind');

Route::get('/admin/admission-forms', 'Admin\AdmissionFormController@index')->name('admin.admission_forms');
// One device per student (Admin\StudentDeviceController)
Route::get('/admin/student-devices', 'Admin\StudentDeviceController@index')->name('admin.devices');
Route::post('/admin/student-devices/setting', 'Admin\StudentDeviceController@setting')->name('admin.devices.setting');
Route::get('/admin/login-code', 'Admin\LoginCodeController@index')->name('admin.login-code');
Route::post('/admin/login-code', 'Admin\LoginCodeController@update')->name('admin.login-code.update');
// Bulk SMS to the students of chosen courses (Admin\BulkSmsController)
Route::get('/admin/bulk-sms', 'Admin\BulkSmsController@index')->name('admin.bulk-sms');
Route::post('/admin/bulk-sms/preview', 'Admin\BulkSmsController@preview')->name('admin.bulk-sms.preview');
Route::post('/admin/bulk-sms/test', 'Admin\BulkSmsController@test')->name('admin.bulk-sms.test');
Route::post('/admin/bulk-sms', 'Admin\BulkSmsController@store')->name('admin.bulk-sms.store');
Route::get('/admin/bulk-sms/{id}', 'Admin\BulkSmsController@show')->where('id', '[0-9]+')->name('admin.bulk-sms.show');
Route::post('/admin/bulk-sms/{id}/next', 'Admin\BulkSmsController@sendNext')->where('id', '[0-9]+')->name('admin.bulk-sms.next');
Route::post('/admin/bulk-sms/{id}/stop', 'Admin\BulkSmsController@stop')->where('id', '[0-9]+')->name('admin.bulk-sms.stop');
Route::post('/admin/bulk-sms/{id}/resume', 'Admin\BulkSmsController@resume')->where('id', '[0-9]+')->name('admin.bulk-sms.resume');
Route::post('/admin/student_info/{studentId}/devices/release', 'Admin\StudentDeviceController@release')->where('studentId', '[0-9]+')->name('admin.devices.release');
Route::post('/admin/student_info/{studentId}/devices/{deviceId}/{action}', 'Admin\StudentDeviceController@action')
    ->where(['studentId' => '[0-9]+', 'deviceId' => '[0-9]+'])->name('admin.devices.action');
Route::get('/admin/student_info/{studentId}', 'Admin\StudentProfileController@show')->where('studentId', '[0-9]+')->name('admin.student');
Route::post('/admin/enable/otpRequired/{id}', 'AdminController@enableOtp');
Route::post('/admin/disable/otpRequired/{id}', 'AdminController@disableOtp');
Route::get('/admin/profile/user/{id}', 'Admin\StudentProfileController@legacyProfile')->where('id', '[0-9]+');

Route::get('/admin/updateProfile/user/{id}', 'Admin\StudentProfileController@edit')->where('id', '[0-9]+')->name('admin.student.edit');
Route::post('/admin/updateProfile/user/{id}', 'Admin\StudentProfileController@update')->where('id', '[0-9]+');

Route::get('/admin/payment/user/{id}', 'Admin\StudentProfileController@subscriptions')->where('id', '[0-9]+')->name('admin.student.subscriptions');
Route::post('/admin/updateSubscription/user/{userId}/batch/{batchId}', 'AdminController@update_subscription');


Route::get('/admin/lecture/user/{id}', 'Admin\StudentProfileController@access')->where('id', '[0-9]+')->defaults('focus', 'schedule')->name('admin.student.access');
Route::get('/admin/live_class/user/{id}', 'Admin\StudentProfileController@access')->where('id', '[0-9]+')->defaults('focus', 'live');
Route::get('/admin/discussion/user/{id}', 'Admin\StudentProfileController@access')->where('id', '[0-9]+')->defaults('focus', 'discussion');
Route::get('/admin/exam/user/{id}', 'Admin\StudentProfileController@exams')->where('id', '[0-9]+')->name('admin.student.exams');
Route::get('/admin/modeltest/user/{id}', 'Admin\StudentProfileController@exams')->where('id', '[0-9]+');




Route::get('/admin/analytics', 'AdminController@adminAnalytics')->name('admin.analytics');
Route::get('/admin/analytics/subjects', 'AdminController@analyticsSubjects');
Route::get('/admin/analytics/lectures', 'AdminController@analyticsLectures');
Route::post('/admin/student-delete/{id}', 'AdminController@student_delete')->name('s.delete');
Route::get('/admin/exam-wise-result', 'AdminController@point')->name('admin.point');
Route::get('/admin/exam-wise-result/{id}', 'Admin\\ResultsController@exam')->where('id', '[0-9]+')->name('admin.point_lint');
Route::get('/admin/search', 'AdminController@search')->name('search');
Route::get('/admin/student/result', 'Admin\\ResultsController@index')->name('result');
Route::get('/admin/student/ex/result', 'AdminController@student_ex_result')->name('exam.wish.result');
Route::get('/admin/student/vie/result/{id}', 'AdminController@m_view')->name('exam.wish.view');
Route::get('/admin/student/view/result', 'AdminController@res_view')->name('exam.res_view.view');
Route::match(['get', 'post'], '/admin/lecture-sheet', 'LectureSheetController@allsheet')->name('student.result');
Route::get('/admin/add/lecture-sheet', 'LectureSheetController@addSheet')->name('add.sheet');
Route::post('/admin/upload/lecture-sheet', 'LectureSheetController@sheetUploads')->name('sheet.Uploads');
Route::post('/admin/update/lecture-sheet', 'LectureSheetController@sheetUpdate')->name('sheet.Updated');
Route::get('/admin/view/lecture-sheet/{id}', 'LectureSheetController@viewSheet')->name('sheet.view');
Route::get('/admin/edit/lecture-sheet/{id}', 'LectureSheetController@editSheet')->name('sheet.edit');
Route::post('/admin/delete/lecture-sheet/{id}', 'LectureSheetController@deleteSheet')->name('sheet.delete');
Route::post('/admin/restore/lecture-sheet/{id}', 'LectureSheetController@restoreSheet')->name('sheet.restore');

Route::get('/admin/edit/lecturesheetupdate', 'LectureSheetController@youtubevideoidupdate');
Route::post('/admin/lecture-sheet/{id}/video', 'Admin\LectureVideoController@upload')->where('id', '[0-9]+')->name('admin.lecture.video.upload');
Route::post('/admin/lecture-sheet/{id}/video/remove', 'Admin\LectureVideoController@remove')->where('id', '[0-9]+')->name('admin.lecture.video.remove');
Route::post('/admin/update/youtubevideoid', 'LectureSheetController@youtubevideoidsubmit');




//review//
Route::get('/admin/all/review', 'NoticController@allreview')->name('all.review');
Route::get('/admin/add/review', 'NoticController@addreview')->name('add.review');
Route::post('/admin/upload/review', 'NoticController@reviewUploads')->name('review.Uploads');
Route::delete('/admin/delete/review/{id}', 'NoticController@deletereview')->name('review.delete');
Route::get('/admin/view/review/{id}', 'NoticController@viewreview')->name('review.view');
Route::get('/admin/edit/review/{id}', 'NoticController@editreview')->name('review.edit');
Route::post('/admin/update/review/{id}', 'NoticController@updatereview')->name('review.update');


//new//
Route::get('/admin/all/news', 'NoticController@allNews')->name('all.news');
Route::get('/admin/add/news', 'NoticController@addNews')->name('add.news');
Route::post('/admin/upload/news', 'NoticController@NewsUploads')->name('news.Uploads');
Route::post('/admin/delete/news/{id}', 'NoticController@deleteNews')->name('news.delete');
Route::get('/admin/view/news/{id}', 'NoticController@viewNews')->name('news.view');



//book//
Route::get('/admin/all/books', 'BookController@index')->name('book.index');
Route::get('/admin/add/book', 'BookController@create')->name('book.create');
Route::post('/admin/add/book', 'BookController@store')->name('book.store');
Route::get('/admin/view/book/{id}', 'BookController@view')->name('book.view');
Route::get('/admin/edit/book/{id}', 'BookController@edit')->name('book.edit');
Route::post('/admin/edit/book/{id}', 'BookController@update')->name('book.update');
Route::post('/admin/delete/book/{id}', 'BookController@delete')->name('book.delete');

//Mentors//
Route::get('/admin/all/mentors', 'MentorController@index')->name('all.mentors');
Route::post('/admin/mentors/order', 'MentorController@saveOrder')->name('mentors.order');
Route::get('/admin/add/mentor', 'MentorController@create')->name('add.mentor');
Route::post('/admin/add/mentor', 'MentorController@store')->name('store.mentor');
Route::get('/admin/view/mentor/{id}', 'MentorController@view')->name('mentor.view');
Route::get('/admin/edit/mentor/{id}', 'MentorController@edit')->name('mentor.edit');
Route::post('/admin/update/mentor/{id}', 'MentorController@update')->name('mentor.Updated');
Route::delete('/admin/delete/mentor/{id}', 'MentorController@delete')->name('mentor.delete');

//notic//
Route::get('/admin/all/notice', 'NoticController@all_Notic')->name('all.notice');
Route::get('/admin/add/notice', 'NoticController@add_Notic')->name('add.notice');
Route::post('/admin/upload/notice', 'NoticController@notic_Uploads')->name('notice.Uploads');
Route::get('/admin/view/notice/{id}', 'NoticController@view_notic')->name('notice.view');
Route::get('/admin/edit/notice/{id}', 'NoticController@edit_notic')->name('notice.edit');
Route::post('/admin/delete/notice/{id}', 'NoticController@delete_notic')->name('notice.delete');
Route::post('/admin/update/notice', 'NoticController@notic_Update')->name('notice.Updated');


//job//
Route::get('/admin/all/job', 'JobController@alljob')->name('all.job');
Route::get('/admin/add/job', 'JobController@addjob')->name('add.job');
Route::post('/admin/upload/job', 'JobController@jobUploads')->name('job.Uploads');

//modeltest//
Route::get('/admin/all/model', 'ModeltestController@allmodel')->name('all.model');
Route::get('/admin/add/model', 'ModeltestController@addmodel')->name('add.model');


//question bank//
Route::get('/admin/question_bank', 'QuestionBankController@question_bank');
Route::get('/admin/add/question_bank_topic', 'QuestionBankController@addmodel');
Route::post('/admin/upload/question_bank_topic', 'QuestionBankController@modelUploads');
Route::get('/admin/edit/question_bank_topic/{id}', 'QuestionBankController@edittest');
Route::post('/admin/update/question_bank_topic', 'QuestionBankController@testUpdate');
Route::post('/admin/delete/question_bank_topic/{id}', 'QuestionBankController@deletetest');
Route::post('/admin/visibility/question_bank_topic/{id}', 'QuestionBankController@setVisibility')->where('id', '[0-9]+')->name('qb.visibility');

Route::get('/admin/question_bank_questions/{id}', 'QuestionBankController@all_questions');
Route::get('/admin/edit/question_bank_questions/{id}', 'QuestionBankController@edit_questions')->name('qb.edit.question');
Route::post('/admin/delete/question_bank_questions/{id}', 'QuestionBankController@delete_questions')->name('qb.delete.question');
Route::post('/admin/edit/question_bank_questions/{id}', 'QuestionBankController@edit_submit_questions')->name('qb.edit.submit.question');
Route::get('/admin/add/question_bank_questions/{id}', 'QuestionBankController@add_questions')->name('qb.add.question');
Route::post('/admin/add/question_bank_questions/{id}', 'QuestionBankController@add_submit_questions')->name('qb.add.question.submit');

Route::get('/admin/solve/question_bank_topic/{id}', 'QuestionBankController@solve');


//bt modification for get lectures
Route::get('/admin/add/model/lectures', 'ModeltestController@getLectures')->name('get.lectures');


Route::get('/admin/view/{id}', 'AdminController@view')->name('view');

Route::get('/admin/solve/{id}', 'AdminController@solve')->name('solve');

Route::get('/admin/result/{id}', 'WebsiteController@admin_point_list');




Route::get('/admin/questions/{id}', 'ModeltestController@all_questions')->name('all.question');
Route::get('/admin/edit/questions/{id}', 'ModeltestController@edit_questions')->name('edit.question');
Route::post('/admin/delete/questions/{id}', 'ModeltestController@delete_questions')->name('delete.question');
Route::post('/admin/edit/questions/{id}', 'ModeltestController@edit_submit_questions')->name('edit.submit.question');
Route::get('/admin/add/questions/{id}', 'ModeltestController@add_questions')->name('add.question');
Route::post('/admin/add/questions/{id}', 'ModeltestController@add_submit_questions')->name('add.question.submit');

Route::get('/admin/all/option/{id}', 'ModeltestController@all_option')->name('all.option');
Route::get('/admin/edit/option/{id}', 'ModeltestController@edit_option')->name('edit.option');
Route::post('/admin/edit/option/{id}', 'ModeltestController@update_option')->name('up.option');
Route::get('/admin/add/option/{id}', 'ModeltestController@add_option')->name('add.option');
Route::post('/admin/add/option/{id}', 'ModeltestController@add_submit_option')->name('add.option.submit');

Route::post('/admin/addQuestionsToTest', 'ModeltestController@addQuestionsToTest')->name('add.questions.to.test');
Route::post('/admin/upload/model', 'ModeltestController@modelUploads')->name('model.Uploads');
Route::get('/admin/view/modeltest/{id}', 'ModeltestController@viewtest')->name('model.view');
Route::get('/admin/edit/modeltest/{id}', 'ModeltestController@edittest')->name('model.edit');
Route::post('/admin/delete/modeltest/{id}', 'ModeltestController@deletetest')->name('model.delete');
Route::post('/admin/visibility/model/{id}', 'ModeltestController@setVisibility')->where('id', '[0-9]+')->name('model.visibility');
Route::post('/admin/update/modeltest', 'ModeltestController@testUpdate')->name('model.Updated');

//modelexam/
Route::get('/admin/all/exam', 'ModelexamController@allexam')->name('all.exam');
Route::get('/admin/add/exam', 'ModelexamController@addexam')->name('add.exam');
Route::post('/admin/upload/exam', 'ModelexamController@examUploads')->name('exam.Uploads');
Route::get('/admin/add/anytime-exam/{id}', 'ModelexamController@createdq')->name('createdq');

//subject/
Route::get('/admin/all/subject', 'SubjectController@allsubject')->name('all.subject');
Route::get('/admin/add/subject', 'SubjectController@addsubject')->name('add.subject');
Route::post('/admin/upload/subject', 'SubjectController@subjectUploads')->name('subject.Uploads');
Route::get('/admin/view/subject/{id}', 'SubjectController@viewsubject')->name('subject.view');
Route::get('/admin/edit/subject/{id}', 'SubjectController@editsubject')->name('subject.edit');
Route::post('/admin/delete/subject/{id}', 'SubjectController@deletesubject')->name('subject.delete');
Route::post('/admin/restore/subject/{id}', 'SubjectController@restoresubject')->name('subject.restore');
Route::get('/admin/show/modeltests/{id}', 'SubjectController@showModelTests')->name('show.modeltests');
Route::post('/admin/update/subject', 'SubjectController@subjectUpdate')->name('subject.Updated');

//Paidmember route//
Route::get('/admin/paid/member', 'PaidmemberController@paidmember')->name('paidmember');
Route::post('/admin/paid/member/approve/{id}', 'PaidmemberController@approveMember')->name('paidmember.approve');
Route::get('/admin/paid/member/view/{id}', 'PaidmemberController@memberview')->name('paidmember.view');
Route::post('/admin/paid/member/delete/{id}', 'PaidmemberController@memberdelete')->name('paidmember.delete');

Route::post('/admin/paid/member/update', 'PaidmemberController@student_update')->name('paidmember.update');



// Outstanding dues and manual settlement of old ones (Admin\DuesController).
Route::get('/admin/dues', 'Admin\DuesController@index')->name('admin.dues');
Route::get('/admin/dues/bulk', 'Admin\\DuesController@bulk')->name('admin.dues.bulk');
Route::post('/admin/dues/bulk', 'Admin\\DuesController@bulkRun')->name('admin.dues.bulk.run');
Route::post('/admin/dues/bulk/{bulkId}/undo', 'Admin\\DuesController@bulkUndo')->where('bulkId', '[0-9a-f-]{36}')->name('admin.dues.bulk.undo');
Route::get('/admin/dues/{id}', 'Admin\DuesController@show')->where('id', '[0-9]+')->name('admin.dues.show');
Route::post('/admin/dues/{id}', 'Admin\DuesController@store')->where('id', '[0-9]+')->name('admin.dues.store');
Route::post('/admin/dues/settlements/{id}/undo', 'Admin\DuesController@undo')->where('id', '[0-9]+')->name('admin.dues.undo');
// Enrolment confirmation SMS by hand: a whole batch, ticked students or one enrolment (before the resource: "confirmations" is not an id)
Route::get('/admin/batch_student/confirmations', 'Admin\EnrolmentConfirmationController@index')->name('admin.confirmations');
Route::post('/admin/batch_student/confirmations/send', 'Admin\EnrolmentConfirmationController@send')->name('admin.confirmations.send');
Route::post('/admin/batch_student/{id}/confirmation', 'Admin\EnrolmentConfirmationController@sendOne')->where('id', '[0-9]+')->name('admin.confirmations.one');
Route::resource('/admin/batch_student', 'Admin\BatchStudentController');
//bt modificaiton
Route::post('/admin/batch_student/enroll', 'Admin\BatchStudentController@loadData')->name('data-enroll');
Route::get('/admin/batch_student/{batchId}/enrolled', 'Admin\BatchStudentController@enrolledData');
Route::get('/admin/batch_student/{batchId}/mobile', 'Admin\BatchStudentController@enrolledMobile');
Route::get('/admin/batch_student/{batchId}/whatsapp', 'Admin\BatchStudentController@enrolledWhatsapp');
Route::get('/admin/updateInformation/user/{studentId}/batch/{batchId}/batchSubscription/{enrollId}', 'AdminController@viewInformation');
Route::post('/admin/updateInformation/user/{studentId}/batch/{batchId}/batchSubscription/{enrollId}', 'AdminController@updateInformation');


Route::resource('/admin/payment_history', 'Admin\BatchSubscriptionHistoryController');
Route::post('/admin/payment_history/loadData', 'Admin\BatchSubscriptionHistoryController@loadData')->name('data-payment');



Route::post('/admin/enroll/approve/{id}', 'Admin\BatchStudentController@approve')->name('batch_student_approve');
Route::post('/admin/enroll/reject/{id}', 'Admin\BatchStudentController@reject')->name('batch_student_reject');
Route::post('/admin/enroll/deactivate/{id}', 'Admin\BatchStudentController@deactivate')->name('batch_student_deactivate');
Route::post('/admin/enroll/activate/{id}', 'Admin\BatchStudentController@activate')->name('batch_student_activate');

##Admin Payment Controller
Route::get('/admin/payment-checks', 'Admin\PaymentCheckController@index')->name('admin.payment_checks');
Route::post('/admin/payment-checks/ok', 'Admin\PaymentCheckController@ok')->name('admin.payment_checks.ok');
Route::post('/admin/payment-checks/remove/{id}', 'Admin\PaymentCheckController@removeCopy')->where('id', '[0-9]+')->name('admin.payment_checks.remove');
Route::post('/admin/payment-checks/undo/{id}', 'Admin\PaymentCheckController@undo')->where('id', '[0-9]+')->name('admin.payment_checks.undo');
Route::resource('/admin/payment', 'Admin\PaymentController');
Route::post('/admin/payment/report', 'Admin\PaymentController@PaymentDataLoad')->name('payment_data_load');
Route::post('/admin/payment/approval/{id}', 'Admin\PaymentController@approval')->name('payment_approval');
Route::post('/admin/payment/reject/{id}', 'Admin\PaymentController@reject')->name('payment_reject');

//Paidmember route//
Route::get('/admin/due/member', 'PaidmemberController@all_due')->name('duemember');
Route::post('/admin/due/member/approve/{id}', 'PaidmemberController@dueMember')->name('due.approve');
Route::get('/admin/due/member/view/{id}', 'PaidmemberController@dueview')->name('due.view');
Route::post('/admin/due/member/delete/{id}', 'PaidmemberController@duedelete')->name('due.delete');


//batch//
Route::get('/admin/addmition/batch', 'MembershipController@all')->name('all.batch');
Route::get('/admin/addmition/batch/add', 'MembershipController@add')->name('add.batch');
Route::post('/admin/addmition/batch/add', 'MembershipController@submit')->name('submit.batch');
Route::post('/admin/addmition/batch/update', 'MembershipController@update')->name('update.batch');
Route::get('/admin/addmition/batch/edit/{id}', 'MembershipController@edit')->name('edit.batch');
Route::post('/admin/addmition/batch/delete/{id}', 'MembershipController@delete')->name('delete.batch');
Route::post('/admin/addmition/batch/restore/{id}', 'MembershipController@restore')->name('restore.batch');

//bt modification start
Route::get('admin/admission/showbatchduration', 'MembershipController@showDuration')->name('show.duration');
Route::get('admin/admission/addbatchduration', 'MembershipController@addBatchDuration')->name('add.duration');
Route::post('admin/admission/storebatchduration', 'MembershipController@storeBatchDuration')->name('store.duration');
Route::get('admin/admission/editbatchduration/{id}', 'MembershipController@editBatchDuration')->name('edit.duration');
Route::post('admin/admission/updatebatchduration', 'MembershipController@updateBatchDuration')->name('update.duration');

//bt modification report
Route::get('/admin/report/summary', 'MembershipController@summaryReport')->name('report.summary');
Route::post('/admin/report/summary/data', 'MembershipController@summaryReportDataload')->name('report.summary.dataload');

Route::get('admin/help', 'HelpController@index');
Route::get('admin/help/add', 'HelpController@create');
Route::post('admin/help/add', 'HelpController@store');
Route::get('admin/help/update/{id}', 'HelpController@edit');
Route::post('admin/help/update', 'HelpController@updateHelp');

//bt modification end

//user route//
Route::get('/admin/all/student', 'UserController@allstudent')->name('allstudent');
Route::post('/admin/student/approve/{id}', 'UserController@student_approve')->name('student_approve');
Route::post('/admin/student/pending/{id}', 'UserController@student_pending')->name('student_pending');
// Admin accounts (super admins only, see App\Support\AdminAccess). "Delete" switches an account off.
Route::get('/admin/all/user', 'Admin\AdminUserController@index')->name('alluser');
Route::get('/admin/view/user/{id}', 'Admin\AdminUserController@edit')->where('id', '[0-9]+')->name('user.view');
Route::post('/admin/delete/user/{id}', 'Admin\AdminUserController@disable')->where('id', '[0-9]+')->name('user.delete');
Route::get('/admin/create/user', 'Admin\AdminUserController@create')->name('user.add');
Route::post('/admin/store/user', 'Admin\AdminUserController@store')->name('user.store');

Route::get('/admin/books', 'VisitorController@all_books')->name('all.books');
Route::get('/admin/books/add', 'VisitorController@add_books')->name('add.books');
Route::post('/admin/books/uploads', 'VisitorController@store')->name('books.store');
Route::get('/admin/books/edit/{id}', 'VisitorController@edit')->name('downloads.edit');
Route::post('/admin/books/edit/{id}', 'VisitorController@update')->name('downloads.update');
Route::post('/admin/books/archive/{id}', 'VisitorController@archive')->name('downloads.archive');
Route::post('/admin/books/restore/{id}', 'VisitorController@restore')->name('downloads.restore');

// batchPackage
Route::get('/admin/batchPackage', 'BatchpackateController@index')->name('');
Route::get('/admin/batchPackage/create', 'BatchpackateController@create')->name('');
Route::post('/admin/batchPackage/create', 'BatchpackateController@store')->name('');
Route::get('/admin/batchPackage/edit/{id}', 'BatchpackateController@edit')->name('');
Route::post('/admin/batchPackage/edit/{id}', 'BatchpackateController@update')->name('');

Route::post('/admin/batchPackage/delete/{id}', 'BatchpackateController@batch_delete')->name('');



Route::get('/admin/banner', 'BannerController@index')->name('');
Route::get('/admin/banner/create', 'BannerController@create')->name('');
Route::post('/admin/banner/create', 'BannerController@store')->name('');
Route::get('/admin/banner/edit/{id}', 'BannerController@edit')->name('');
Route::post('/admin/banner/edit/{id}', 'BannerController@update')->name('');
Route::post('/admin/banner/delete/{id}', 'BannerController@delete')->name('');


Route::post('/admin/chapter/delete/{id}', 'Admin\ChapterController@archive')->name('admin.chapter.archive');
Route::post('/admin/chapter/restore/{id}', 'Admin\ChapterController@restore')->name('admin.chapter.restore');
Route::get('/admin/chapter/create', 'Admin\ChapterController@index')->name('admin.chapters');
Route::post('/admin/chapter/create', 'Admin\ChapterController@store');
Route::get('/admin/chapter/edit/{id}', 'Admin\ChapterController@edit');
Route::post('/admin/chapter/edit/{id}', 'Admin\ChapterController@update');

}); // end of legacy admin group


/**
 * Video lecture load for
 */
Route::get('/app/video/{id}', 'App\VideoLectureController@playVideo');

//bt modification for report



// cms (overview page lives in the authenticated admin group below)



Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'admin']], function () {
    Route::get('locations', 'Admin\LocationController@index')->name('admin.locations.index');
    Route::post('locations', 'Admin\LocationController@store')->name('admin.locations.store');
    // must come before locations/{id}, otherwise "section-title" is treated as an id
    Route::put('locations/section-title', 'Admin\LocationController@sectionTitleUpdate')->name('admin.locations.section-title-update');
    Route::put('locations/{id}', 'Admin\LocationController@update')->name('admin.locations.update');
    Route::delete('locations/{id}', 'Admin\LocationController@destroy')->name('admin.locations.destroy');
});




Route::group(['prefix' => 'admin', 'middleware' => ['auth', 'admin'], 'as' => 'admin.'], function () {
    Route::post('clear-cache', 'Admin\CacheController@clear')->name('clear-cache');
    Route::get('cms', 'Admin\CmsController@index')->name('cms.index');
    Route::get('home-page-edit', function () { return redirect()->route('admin.cms.index'); });
    Route::post('sections/hide-older', 'Admin\SectionController@hideOlder')->name('sections.hide-older');
    Route::post('sections/{section}/toggle', 'Admin\SectionController@toggle')->name('sections.toggle');
    Route::post('sections/{section}/move', 'Admin\SectionController@move')->name('sections.move');
    Route::resource('sections', 'Admin\SectionController');
    Route::post('menus/{menu}/toggle', 'Admin\MenuController@toggle')->name('menus.toggle');
    Route::post('menus/{menu}/visibility', 'Admin\MenuController@visibility')->name('menus.visibility');
    Route::post('menus/{menu}/move/{direction}', 'Admin\MenuController@move')->where('direction', 'up|down')->name('menus.move');
    Route::resource('menus', 'Admin\MenuController');
    Route::get('sections/{section}/data-input', 'Admin\SectionController@dataInput')->name('sections.data-input');
    Route::post('sections/{section}/data-input', 'Admin\SectionController@saveData')->name('sections.save-data');
    Route::resource('batch-categories', 'Admin\BatchCategoryController');
    Route::get('mobile-nav', 'Admin\MobileNavController@index')->name('mobile-nav.index');
    Route::post('mobile-nav', 'Admin\MobileNavController@update')->name('mobile-nav.update');
    Route::get('pages', 'Admin\PageController@index')->name('pages.index');
    Route::get('pages/{slug}/edit', 'Admin\PageController@edit')->name('pages.edit');
    Route::post('pages/{slug}', 'Admin\PageController@update')->name('pages.update');
    Route::get('static-pages', 'Admin\StaticPageController@index')->name('static-pages.index');
    Route::get('static-pages/create', 'Admin\StaticPageController@create')->name('static-pages.create');
    Route::post('static-pages', 'Admin\StaticPageController@store')->name('static-pages.store');
    Route::get('static-pages/{id}/edit', 'Admin\StaticPageController@edit')->where('id', '[0-9]+')->name('static-pages.edit');
    Route::post('static-pages/{id}', 'Admin\StaticPageController@update')->where('id', '[0-9]+')->name('static-pages.update');
    Route::post('static-pages/{id}/delete', 'Admin\StaticPageController@destroy')->where('id', '[0-9]+')->name('static-pages.destroy');
    Route::get('popup-notices', 'Admin\PopupNoticeController@index')->name('popup-notices.index');
    Route::get('popup-notices/create', 'Admin\PopupNoticeController@create')->name('popup-notices.create');
    Route::post('popup-notices', 'Admin\PopupNoticeController@store')->name('popup-notices.store');
    Route::get('popup-notices/{id}/edit', 'Admin\PopupNoticeController@edit')->where('id', '[0-9]+')->name('popup-notices.edit');
    Route::post('popup-notices/{id}', 'Admin\PopupNoticeController@update')->where('id', '[0-9]+')->name('popup-notices.update');
    Route::post('popup-notices/{id}/toggle', 'Admin\PopupNoticeController@toggle')->where('id', '[0-9]+')->name('popup-notices.toggle');
    Route::post('popup-notices/{id}/delete', 'Admin\PopupNoticeController@destroy')->where('id', '[0-9]+')->name('popup-notices.destroy');

    Route::get('practice-exams', 'Admin\PracticeExamController@index')->name('practice-exams.index');
    Route::get('practice-exams/create', 'Admin\PracticeExamController@create')->name('practice-exams.create');
    Route::post('practice-exams', 'Admin\PracticeExamController@store')->name('practice-exams.store');
    Route::get('practice-exams/{id}/edit', 'Admin\PracticeExamController@edit')->where('id', '[0-9]+')->name('practice-exams.edit');
    Route::post('practice-exams/{id}', 'Admin\PracticeExamController@update')->where('id', '[0-9]+')->name('practice-exams.update');
    Route::post('practice-exams/{id}/toggle', 'Admin\PracticeExamController@toggle')->where('id', '[0-9]+')->name('practice-exams.toggle');
    Route::post('practice-exams/{id}/delete', 'Admin\PracticeExamController@destroy')->where('id', '[0-9]+')->name('practice-exams.destroy');
    Route::get('practice-exams/{id}/results', 'Admin\PracticeExamController@results')->where('id', '[0-9]+')->name('practice-exams.results');
    Route::get('practice-exams/{id}/questions', 'Admin\PracticeExamController@questions')->where('id', '[0-9]+')->name('practice-exams.questions');
    Route::get('practice-exams/{id}/questions/add', 'Admin\PracticeExamController@createQuestion')->where('id', '[0-9]+')->name('practice-exams.questions.create');
    Route::post('practice-exams/{id}/questions/add', 'Admin\PracticeExamController@storeQuestion')->where('id', '[0-9]+')->name('practice-exams.questions.store');
    Route::get('practice-exams/question/{qid}', 'Admin\PracticeExamController@editQuestion')->where('qid', '[0-9]+')->name('practice-exams.question.edit');
    Route::post('practice-exams/question/{qid}', 'Admin\PracticeExamController@updateQuestion')->where('qid', '[0-9]+')->name('practice-exams.question.update');
    Route::post('practice-exams/question-delete/{qid}', 'Admin\PracticeExamController@destroyQuestion')->where('qid', '[0-9]+')->name('practice-exams.question.destroy');
    Route::get('practice-exams/{id}/copy', 'Admin\PracticeExamController@copyForm')->where('id', '[0-9]+')->name('practice-exams.copy');
    Route::post('practice-exams/{id}/copy', 'Admin\PracticeExamController@copy')->where('id', '[0-9]+')->name('practice-exams.copy.store');

    Route::get('offline-classes', 'Admin\OfflineClassController@index')->name('offline-classes.index');
    Route::post('offline-classes/settings', 'Admin\OfflineClassController@settings')->name('offline-classes.settings');
    Route::get('offline-classes/create', 'Admin\OfflineClassController@create')->name('offline-classes.create');
    Route::post('offline-classes', 'Admin\OfflineClassController@store')->name('offline-classes.store');
    Route::get('offline-classes/{id}', 'Admin\OfflineClassController@show')->where('id', '[0-9]+')->name('offline-classes.show');
    Route::get('offline-classes/{id}/edit', 'Admin\OfflineClassController@edit')->where('id', '[0-9]+')->name('offline-classes.edit');
    Route::post('offline-classes/{id}', 'Admin\OfflineClassController@update')->where('id', '[0-9]+')->name('offline-classes.update');
    Route::post('offline-classes/{id}/toggle', 'Admin\OfflineClassController@toggle')->where('id', '[0-9]+')->name('offline-classes.toggle');
    Route::post('offline-classes/{id}/delete', 'Admin\OfflineClassController@destroy')->where('id', '[0-9]+')->name('offline-classes.destroy');
    Route::post('offline-classes/bookings/{id}/cancel', 'Admin\OfflineClassController@cancelBooking')->where('id', '[0-9]+')->name('offline-bookings.cancel');
    Route::post('offline-classes/bookings/{id}/sms', 'Admin\OfflineClassController@resendSms')->where('id', '[0-9]+')->name('offline-bookings.sms');

    Route::get('messages', 'Admin\MessageController@index')->name('messages.index');
    Route::get('messages/{message}', 'Admin\MessageController@show')->name('messages.show');
    Route::post('messages/{message}/unread', 'Admin\MessageController@markUnread')->name('messages.unread');
    Route::delete('messages/{message}', 'Admin\MessageController@destroy')->name('messages.destroy');

    Route::get('/subscribers', 'SubscriberController@index')->name('subscribers.index');
    Route::get('/subscribers/export', 'SubscriberController@export')->name('subscribers.export');
    Route::delete('/subscribers/{subscriber}', 'SubscriberController@destroy')->name('subscribers.destroy');

    Route::get('/social-media', 'Admin\AdminController@socialMediaView')->name('social-media.index');
    Route::post('/social-media', 'Admin\AdminController@socialMediaUpdate')->name('social-media.update');



    Route::get('/site-settings', 'Admin\AdminController@siteSettingShow')->name('site-settings.index');
    Route::post('/site-settings', 'Admin\AdminController@siteSettingUpdate')->name('site-settings.update');

    // Admin accounts, roles and the activity log (access rules: App\Support\AdminAccess)
    Route::post('users/{id}', 'Admin\AdminUserController@update')->where('id', '[0-9]+')->name('users.update');
    Route::post('users/{id}/disable', 'Admin\AdminUserController@disable')->where('id', '[0-9]+')->name('users.disable');
    Route::post('users/{id}/enable', 'Admin\AdminUserController@enable')->where('id', '[0-9]+')->name('users.enable');
    Route::get('account', 'Admin\AdminUserController@account')->name('account');
    Route::post('account', 'Admin\AdminUserController@accountUpdate')->name('account.update');

    Route::get('roles', 'Admin\RoleController@index')->name('roles.index');
    Route::get('roles/create', 'Admin\RoleController@create')->name('roles.create');
    Route::post('roles', 'Admin\RoleController@store')->name('roles.store');
    Route::get('roles/{id}/edit', 'Admin\RoleController@edit')->where('id', '[0-9]+')->name('roles.edit');
    Route::post('roles/{id}', 'Admin\RoleController@update')->where('id', '[0-9]+')->name('roles.update');
    Route::post('roles/{id}/delete', 'Admin\RoleController@destroy')->where('id', '[0-9]+')->name('roles.destroy');

    Route::get('activity', 'Admin\ActivityLogController@index')->name('activity');

    // Class schedules and course content (one controller; {kind} comes from the route)
    foreach (['schedules' => 'schedule', 'course-content' => 'content'] as $prefix => $kind) {
        Route::get($prefix, 'Admin\CourseDocumentController@index')->defaults('kind', $kind)->name($kind . '-docs.index');
        Route::get($prefix . '/create', 'Admin\CourseDocumentController@create')->defaults('kind', $kind)->name($kind . '-docs.create');
        Route::post($prefix, 'Admin\CourseDocumentController@store')->defaults('kind', $kind)->name($kind . '-docs.store');
        Route::get($prefix . '/{id}/edit', 'Admin\CourseDocumentController@edit')->defaults('kind', $kind)->where('id', '[0-9]+')->name($kind . '-docs.edit');
        Route::post($prefix . '/{id}', 'Admin\CourseDocumentController@update')->defaults('kind', $kind)->where('id', '[0-9]+')->name($kind . '-docs.update');
        Route::post($prefix . '/{id}/cards', 'Admin\CourseDocumentController@attach')->defaults('kind', $kind)->where('id', '[0-9]+')->name($kind . '-docs.attach');
        Route::post($prefix . '/{id}/delete', 'Admin\CourseDocumentController@destroy')->defaults('kind', $kind)->where('id', '[0-9]+')->name($kind . '-docs.destroy');
    }
});

// Public pages for the documents above; course cards link here (schedule link / content link).
Route::get('class-schedule/{slug}', 'CourseDocumentPageController@show')->defaults('kind', 'schedule')->where('slug', '[a-z0-9-]+')->name('class-schedule');
Route::get('course-content/{slug}', 'CourseDocumentPageController@show')->defaults('kind', 'content')->where('slug', '[a-z0-9-]+')->name('course-content');


Route::post('subscribers', 'SubscriberController@store')->name('subscribers.store');

// Static pages from Admin → Website content → Static pages, at /{slug}. Keep this last: the
// fallback only answers addresses no route above has (App\Support\StaticPages).
Route::fallback('StaticPageController@show');
