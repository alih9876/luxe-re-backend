<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class RenameColumnNameInReAttractionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('re_attractions', function (Blueprint $table) {
           $table->renameColumn('latitude', 'lat');
           $table->renameColumn('longitude', 'long');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('re_attractions', function (Blueprint $table) {
            $table->renameColumn('long', 'longitude');
            $table->renameColumn('lat', 'latitude');
        });
    }
}
