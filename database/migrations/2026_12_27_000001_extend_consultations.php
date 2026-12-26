<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('schedule', function (Blueprint $t) {
            $t->index(['facid', 'scheduledate', 'scheduletime']);
            $t->index(['scheduledate', 'scheduletime']);
        });
        Schema::table('appointment', function (Blueprint $t) {
            $t->string('mode', 24)->nullable();
            $t->string('category', 64)->nullable();
            $t->text('purpose')->nullable();
            $t->text('accommodation')->nullable();
            $t->unsignedBigInteger('proposed_schedule')->nullable()->index();
            $t->string('proposed_by', 12)->nullable();
            $t->text('outcome')->nullable();
            $t->text('follow_up')->nullable();
            $t->index(['scheduleid', 'status']);
            $t->index(['pid', 'status']);
        });
        Schema::create('blocked_dates', function (Blueprint $t) {
            $t->foreignId('facid')->constrained('faculty', 'facid')->cascadeOnDelete();
            $t->date('day');
            $t->primary(['facid', 'day']);
        });
        // Keep history even after a legacy cancellation or session removal.
        Schema::create('appointment_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('appoid')->index();
            $t->unsignedBigInteger('sid')->nullable()->index();
            $t->unsignedBigInteger('facid')->index();
            $t->unsignedBigInteger('scheduleid');
            $t->string('actor', 12);
            $t->string('state', 32);
            $t->text('note')->nullable();
            $t->dateTime('created_at')->index();
        });
        Schema::create('audit_events', function (Blueprint $t) {
            $t->id();
            $t->string('actor', 12);
            $t->string('actor_ref', 64);
            $t->string('event', 64)->index();
            $t->unsignedBigInteger('record_id')->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('notification_delivery', function (Blueprint $t) {
            $t->foreignId('notification_id')->primary()->constrained('web_notifications');
            $t->string('event_key', 140)->unique();
            $t->string('state', 16)->index();
            $t->dateTime('updated_at');
        });
        Schema::table('web_notifications', function (Blueprint $t) {
            $t->index(['user_type', 'user_id', 'id']);
        });
    }

    public function down()
    {
        // Restoring old code must not erase history or queued notifications.
        throw new RuntimeException('Forward only. Retain consultation data and restore compatible code.');
    }
};
