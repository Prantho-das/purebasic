<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Additive: admin roles and their permissions, and a way to switch an admin account off
 * without deleting it.
 *
 * - admin_roles / admin_role_permissions: new tables. 'super_admin' is built into the code and
 *   is not stored here.
 * - The 'staff' role that existed in code is stored with the access it already had (every
 *   module, view and manage; not bulk settlement), so nobody's access changes on deploy.
 * - users.disabled_at: new nullable column. Existing accounts stay NULL (active).
 *
 * Down drops only what this migration added.
 */
class CreateAdminRolesTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('admin_roles')) {
            Schema::create('admin_roles', function (Blueprint $table) {
                $table->increments('id');
                $table->string('slug', 40)->unique();
                $table->string('name', 80);
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('admin_role_permissions')) {
            Schema::create('admin_role_permissions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('role_id');
                $table->string('permission', 64);
                $table->unique(['role_id', 'permission']);
            });
        }

        if (!Schema::hasColumn('users', 'disabled_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('disabled_at')->nullable();
            });
        }

        if (!DB::table('admin_roles')->where('slug', 'staff')->exists()) {
            $now = date('Y-m-d H:i:s');
            $id = DB::table('admin_roles')->insertGetId([
                'slug' => 'staff', 'name' => 'Staff',
                'description' => 'Every module, view and change. Not bulk settlement, the activity log, admin users or roles.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
            $modules = [
                'students', 'enrolments', 'payments', 'dues', 'renewals', 'phone_lists',
                'batches', 'course_cards', 'durations', 'categories', 'course_content', 'schedules',
                'subjects', 'chapters', 'lectures', 'exams', 'question_bank', 'results',
                'website', 'notices', 'banners', 'books', 'downloads', 'help',
                'reports', 'analytics',
            ];
            $rows = [];
            foreach ($modules as $m) {
                $rows[] = ['role_id' => $id, 'permission' => $m . '.view'];
                $rows[] = ['role_id' => $id, 'permission' => $m . '.manage'];
            }
            DB::table('admin_role_permissions')->insert($rows);
        }
    }

    public function down()
    {
        if (Schema::hasColumn('users', 'disabled_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('disabled_at');
            });
        }
        Schema::dropIfExists('admin_role_permissions');
        Schema::dropIfExists('admin_roles');
    }
}
