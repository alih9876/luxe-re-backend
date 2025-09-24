<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddThreeUnitsColumnInReInvestorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('re_investors', function (Blueprint $table) {
            $table->string('units_completed')->nullable();
            $table->string('projects_annually')->nullable();
            $table->string('active_projects')->nullable();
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
            $table->dropColumn('units_completed');
            $table->dropColumn('projects_annually');
            $table->dropColumn('active_projects');
        });
    }
}
