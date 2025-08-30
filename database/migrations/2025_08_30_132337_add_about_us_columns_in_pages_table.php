<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAboutUsColumnsInPagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('pages', function (Blueprint $table) {
             $table->string('about_us_video1')->nullable();
             $table->string('about_us_video2')->nullable();
             $table->string('about_us_video3')->nullable();
             $table->string('about_us_video4')->nullable();
             $table->string('about_us_image2')->nullable();
             $table->string('about_us_image3')->nullable();
             $table->string('about_us_image4')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('about_us_video1');
            $table->dropColumn('about_us_video2');
            $table->dropColumn('about_us_video3');
            $table->dropColumn('about_us_video4');
            $table->dropColumn('about_us_image2');
            $table->dropColumn('about_us_image3');
            $table->dropColumn('about_us_image4');
        });
    }
}
