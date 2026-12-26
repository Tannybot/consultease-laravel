<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('concerns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sid')->constrained('student', 'sid');
            $t->foreignId('facid')->nullable()->constrained('faculty', 'facid');
            $t->foreignId('appoid')->nullable()->constrained('appointment', 'appoid')->nullOnDelete();
            $t->boolean('confidential');
            $t->string('dean_ref', 64)->nullable();
            $t->string('category', 64);
            $t->string('status', 24);
            $t->timestamps();
            $t->index(['sid', 'status']);
            $t->index(['facid', 'status']);
            $t->index(['dean_ref', 'status']);
            $t->index('created_at');
        });
        Schema::create('concern_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('concern_id')->constrained('concerns');
            $t->string('actor', 12);
            $t->string('actor_ref', 64);
            $t->string('assigned_to', 12);
            $t->string('assignee_ref', 64);
            $t->string('action', 24);
            $t->string('status', 24);
            $t->text('body');
            $t->dateTime('created_at');
            $t->index(['concern_id', 'id']);
        });
        Schema::create('concern_files', function (Blueprint $t) {
            $t->foreignId('concern_id')->primary()->constrained('concerns');
            $t->string('mime', 24);
            $t->mediumText('payload');
        });
    }

    public function down()
    {
        throw new RuntimeException('Retain confidential records. Use a forward migration.');
    }
};
