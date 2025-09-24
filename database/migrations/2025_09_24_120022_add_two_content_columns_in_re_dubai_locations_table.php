<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTwoContentColumnsInReDubaiLocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('re_dubai_locations', function (Blueprint $table) {
            $table->text('description')->nullable();
            $table->string('qr_code')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('re_dubai_locations', function (Blueprint $table) {
            $table->dropColumn('description');
            $table->dropColumn('qr_code');
        });
    }
}
