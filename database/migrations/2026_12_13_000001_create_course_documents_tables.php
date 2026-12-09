<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: class schedules and course-content documents built in the admin
 * (Admin → Courses → Class schedules / Course content), published as pages that course cards
 * link to through their existing content link (fild_4) and schedule link (fild_5).
 *
 * - course_documents: one schedule or content document. drive_url is an optional Google Drive
 *   file or folder for the whole document.
 * - course_document_items: its weeks (schedule) or sections (content), in order.
 *
 * The stored Staff role (if any) is given the two new modules, as it has every other one.
 *
 * Down drops only these two new tables (the Staff permission rows stay; they are harmless).
 */
class CreateCourseDocumentsTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('course_documents')) {
            Schema::create('course_documents', function (Blueprint $table) {
                $table->increments('id');
                $table->string('kind', 20);                  // schedule | content
                $table->string('title', 150);
                $table->string('slug', 160)->unique();
                $table->string('heading', 200)->nullable();  // the line at the top of the public page
                $table->text('intro')->nullable();           // rich text
                $table->string('drive_url', 500)->nullable();
                $table->tinyInteger('status')->default(0);   // 1 published, 0 draft
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('updated_by')->nullable();
                $table->timestamps();
                $table->index(['kind', 'status']);
            });
        }

        if (!Schema::hasTable('course_document_items')) {
            Schema::create('course_document_items', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('document_id');
                $table->unsignedSmallInteger('position')->default(0);
                $table->string('title', 200);
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->date('live_on')->nullable();
                $table->date('exam_on')->nullable();
                $table->text('topics')->nullable();           // one per line
                $table->unsignedInteger('videos')->nullable();
                $table->unsignedInteger('minutes')->nullable();
                $table->mediumText('body')->nullable();       // rich text
                $table->string('link_url', 500)->nullable();
                $table->string('link_label', 120)->nullable();
                $table->timestamps();
                $table->index(['document_id', 'position']);
            });
        }

        // The stored Staff role keeps "every module": add the two new ones if it lacks them.
        if (Schema::hasTable('admin_roles') && Schema::hasTable('admin_role_permissions')) {
            $staff = DB::table('admin_roles')->where('slug', 'staff')->value('id');
            if ($staff) {
                foreach (['course_content.view', 'course_content.manage', 'schedules.view', 'schedules.manage'] as $p) {
                    if (!DB::table('admin_role_permissions')->where('role_id', $staff)->where('permission', $p)->exists()) {
                        DB::table('admin_role_permissions')->insert(['role_id' => $staff, 'permission' => $p]);
                    }
                }
            }
        }
    }

    public function down()
    {
        Schema::dropIfExists('course_document_items');
        Schema::dropIfExists('course_documents');
    }
}
