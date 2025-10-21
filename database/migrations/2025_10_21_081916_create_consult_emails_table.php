<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConsultEmailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('consult_emails', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('consult_id');
            $table->string('email');
            $table->tinyInteger('is_brochure')->default(0);
            $table->tinyInteger('is_floor_plan')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('consult_emails');
    }
}
