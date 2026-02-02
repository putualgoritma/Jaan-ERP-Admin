<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payreceivables', function (Blueprint $table) {
            $table->id();
            $table->string("code", 50)->nullable();
            $table->string('title', 50);
            $table->tinyText('memo');
            $table->date('register')->nullable();
            $table->decimal('amount', $precision = 12, $scale = 2);
            $table->enum('type', ['payable', 'receivable'])->default(null);
            $table->enum('status', ['pending', 'approved', 'closed'])->default(null);
            $table->timestamps();
            $table->foreignId('user_id')
                ->constrained("users")
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignId('account_id')
                ->constrained("accounts")
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignId('account_pay')
                ->constrained("accounts")
                ->onUpdate('cascade')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payreceivables');
    }
};
