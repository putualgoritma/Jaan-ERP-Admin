<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('refillcontainers', function (Blueprint $table) {
            $table->id();
            $table->date('register');
            $table->bigInteger('user_id')->unsigned()->nullable();
            $table->bigInteger('product_id')->unsigned()->nullable();
            $table->bigInteger('transaction_id')->unsigned()->nullable();
            $table->enum('model', array('empty', 'filled','reject'))->default('empty');
            $table->enum('type', array('C','D'))->default('D');
            $table->integer('amount');
            $table->tinyText('description');
            $table->enum('status', array('pending', 'active', 'close'))->default('active');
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
        Schema::dropIfExists('refillcontainers');
    }
};
