<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSecondaryColumnsInReInvestorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('re_investors', function (Blueprint $table) {
            $table->string('secondary_section_title')->nullable();
            $table->string('secondary_section_image')->nullable();
            $table->text('secondary_section_desc')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('re_investors', function (Blueprint $table) {
            $table->dropColumn('secondary_section_title');
            $table->dropColumn('secondary_section_image');
            $table->dropColumn('secondary_section_desc');
        });
    }
}
