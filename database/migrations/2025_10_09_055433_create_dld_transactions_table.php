<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDldTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('dld_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('transaction_number');
            $table->datetime('instance_date');
            $table->string('group_en');
            $table->string('procedure_en');
            $table->string('is_offplan_en')->nullable();
            $table->string('is_free_hold_en')->nullable();
            $table->string('usage_en')->nullable();
            $table->string('area_en')->nullable();
            $table->string('prop_type_en')->nullable();
            $table->string('prop_sb_type_en')->nullable();
            $table->decimal('trans_value', 15, 2)->nullable();
            $table->decimal('procedure_area', 15, 2)->nullable();
            $table->decimal('actual_area', 15, 2)->nullable();
            $table->string('rooms_en')->nullable();
            $table->string('parking')->nullable();
            $table->string('nearest_metro_en')->nullable();
            $table->string('nearest_mall_en')->nullable();
            $table->string('nearest_landmark_en')->nullable();
            $table->integer('total_buyer')->default(0);
            $table->integer('total_seller')->default(0);
            $table->string('master_project_en')->nullable();
            $table->string('project_en')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('dld_transactions');
    }
}
