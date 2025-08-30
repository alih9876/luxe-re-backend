<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSomeMoreColumnsInPagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('our_team_video')->nullable();
            $table->string('our_team_title')->nullable();
            $table->string('our_team_sub_title')->nullable();
            $table->string('career_video')->nullable();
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
            $table->dropColumn('our_team_video');
            $table->dropColumn('our_team_title');
            $table->dropColumn('our_team_sub_title');
            $table->dropColumn('career_video');
        });
    }
}
