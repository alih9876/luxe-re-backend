<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ChangeRequiredInReAttractionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('re_attractions', function (Blueprint $table) {
            $table->text('icon')->nullable()->change();
            $table->text('image')->nullable()->change();
            $table->string('title',255)->change();
            $table->string('type',255)->change();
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
            //
        });
    }
}
