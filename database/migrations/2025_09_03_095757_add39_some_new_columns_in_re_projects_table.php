<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Add39SomeNewColumnsInReProjectsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('re_projects', function (Blueprint $table) {
            $table->text('attraction_desc')->nullable();
            $table->string('attraction_secondary_title')->nullable();
            $table->text('attraction_secondary_desc')->nullable();
            $table->string('attraction_secondary_image')->nullable();
            $table->text('features_text')->nullable();
            $table->text('investment_potential')->nullable();
            $table->string('brochure_image')->nullable();
            $table->text('gallery_interior')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('re_projects', function (Blueprint $table) {
            $table->dropColumn('attraction_desc');
            $table->dropColumn('attraction_secondary_title');
            $table->dropColumn('attraction_secondary_desc');
            $table->dropColumn('attraction_secondary_image');
            $table->dropColumn('features_text');
            $table->dropColumn('investment_potential');
            $table->dropColumn('brochure_image');
            $table->dropColumn('gallery_interior');
        });
    }
}
