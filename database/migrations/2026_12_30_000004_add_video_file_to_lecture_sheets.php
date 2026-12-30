<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An uploaded video file for a lecture (App\Support\LectureVideo). When set it plays instead of YouTube. */
class AddVideoFileToLectureSheets extends Migration
{
    public function up()
    {
        Schema::table('lecture_sheets', function (Blueprint $t) {
            if (!Schema::hasColumn('lecture_sheets', 'video_file')) {
                $t->string('video_file', 80)->nullable();            // file name in storage/app/lecture-videos
                $t->unsignedBigInteger('video_file_size')->nullable();
                $t->string('video_file_name', 190)->nullable();       // the name it had on the admin's computer
                $t->timestamp('video_uploaded_at')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('lecture_sheets', function (Blueprint $t) {
            $t->dropColumn(['video_file', 'video_file_size', 'video_file_name', 'video_uploaded_at']);
        });
    }
}
