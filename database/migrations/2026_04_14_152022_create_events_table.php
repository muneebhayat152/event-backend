<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            $table->string('title');
            $table->text('description');

            $table->string('category');

            $table->string('location');

            $table->date('event_date');
            $table->time('event_time');

            $table->integer('total_seats');
            $table->integer('available_seats');

            // ❌ image column REMOVED

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('events');
    }
};