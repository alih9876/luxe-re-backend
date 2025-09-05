<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeColumns59InPagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('about_us_video5')->nullable();
            $table->string('about_us_image1')->nullable();
            $table->string('about_us_image5')->nullable();
            $table->string('about_us_media_type')->nullable();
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
            $table->dropColumn('about_us_video5');
             $table->dropColumn('about_us_image1');
             $table->dropColumn('about_us_image5');
             $table->dropColumn('about_us_media_type');
        });
    }
}
