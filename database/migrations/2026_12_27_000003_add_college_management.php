<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('webuser', function (Blueprint $t) {
            $t->boolean('suspended')->default(false);
            $t->unsignedInteger('session_version')->default(0);
        });
        Schema::create('college_settings', function (Blueprint $t) {
            $t->string('setting', 48)->primary();
            $t->boolean('enabled');
        });
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150)->unique();
        });
        foreach (['subject','student'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('course_id')->nullable()->constrained('courses');
            });
        }
        Schema::create('faculty_subjects', function (Blueprint $t) {
            $t->foreignId('facid')->constrained('faculty', 'facid')->cascadeOnDelete();
            $t->foreignId('subject_id')->constrained('subject');
            $t->primary(['facid', 'subject_id']);
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sid')->constrained('student', 'sid');
            $t->foreignId('facid')->constrained('faculty', 'facid');
            $t->string('sender', 12);
            $t->text('body');
            $t->dateTime('created_at');
            $t->index(['sid','facid','id']);
            $t->index(['facid','sid','id']);
        });
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appoid')->constrained('appointment', 'appoid');
            $t->string('author', 12);
            $t->unsignedTinyInteger('rating');
            $t->text('comments')->nullable();
            $t->dateTime('created_at');
            $t->unique(['appoid', 'author']);
        });
        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('audience', 12);
            $t->string('title', 150);
            $t->text('body');
            $t->timestamps();
            $t->index(['audience','id']);
        });
    }

    public function down()
    {
        throw new RuntimeException('Keep account restrictions, messages and academic data during rollback.');
    }
};
