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
        Schema::table('payreceivables', function (Blueprint $table) {
            $table->dropForeign('payreceivables_account_id_foreign');
            $table->dropForeign('payreceivables_account_pay_foreign');
            $table->dropColumn(['title', 'memo', 'amount', 'account_id', 'account_pay']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('payreceivables', function (Blueprint $table) {

        });
    }
};
