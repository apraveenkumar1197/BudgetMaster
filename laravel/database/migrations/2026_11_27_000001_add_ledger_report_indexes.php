<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->index(['pay_mode', 'date'], 'ledgers_pay_mode_date_index');
            $table->index(['type', 'date'], 'ledgers_type_date_index');
            $table->index(['name', 'category', 'type', 'date'], 'ledgers_repayment_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('ledgers', function (Blueprint $table) {
            $table->dropIndex('ledgers_pay_mode_date_index');
            $table->dropIndex('ledgers_type_date_index');
            $table->dropIndex('ledgers_repayment_date_index');
        });
    }
};
