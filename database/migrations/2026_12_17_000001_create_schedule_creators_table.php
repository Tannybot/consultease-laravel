<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateScheduleCreatorsTable extends Migration
{
    public function up()
    {
        // No link means ownership is unknown. A booking is not proof of creation.
        Schema::create('schedule_creators', function (Blueprint $table) {
            $table->unsignedBigInteger('scheduleid')->primary();
            $table->unsignedBigInteger('sid')->index();
            $table->foreign('scheduleid')->references('scheduleid')->on('schedule')->onDelete('cascade');
            $table->foreign('sid')->references('sid')->on('student')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('schedule_creators');
    }
}
