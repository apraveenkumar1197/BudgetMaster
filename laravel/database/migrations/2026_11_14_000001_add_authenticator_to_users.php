<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('authenticator_secret')->nullable();
            $table->timestamp('authenticator_enabled_at')->nullable();
            $table->unsignedBigInteger('authenticator_last_step')->nullable();
            $table->string('authenticator_setup_email_hash')->nullable();
            $table->text('authenticator_pending_secret')->nullable();
            $table->timestamp('authenticator_setup_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'authenticator_secret', 'authenticator_enabled_at', 'authenticator_last_step',
                'authenticator_setup_email_hash', 'authenticator_pending_secret', 'authenticator_setup_expires_at',
            ]);
        });
    }
};
