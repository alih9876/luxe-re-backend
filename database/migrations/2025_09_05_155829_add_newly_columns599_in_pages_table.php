<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNewlyColumns599InPagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('about_us_sectiontwo_video_1')->nullable();
            $table->string('about_us_sectiontwo_image_1')->nullable();
            $table->string('about_us_sectiontwo_video_2')->nullable();
            $table->string('about_us_sectiontwo_image_2')->nullable();
            $table->string('about_us_sectiontwo_video_3')->nullable();
            $table->string('about_us_sectiontwo_image_3')->nullable();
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
            $table->dropColumn('about_us_sectiontwo_video_1');
            $table->dropColumn('about_us_sectiontwo_image_1');
            $table->dropColumn('about_us_sectiontwo_video_2');
            $table->dropColumn('about_us_sectiontwo_image_2');
            $table->dropColumn('about_us_sectiontwo_video_3');
            $table->dropColumn('about_us_sectiontwo_image_3');
        });
    }
}
