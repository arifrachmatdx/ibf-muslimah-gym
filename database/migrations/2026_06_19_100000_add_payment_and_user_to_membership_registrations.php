<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_registrations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->string('access_token', 64)->nullable()->unique()->after('status');
            $table->string('account_setup_token', 64)->nullable()->unique()->after('access_token');
            $table->timestamp('account_setup_token_expires_at')->nullable()->after('account_setup_token');
            $table->string('payment_status')->default('pending')->after('account_setup_token_expires_at');
            $table->timestamp('payment_submitted_at')->nullable()->after('payment_status');
            $table->timestamp('payment_verified_at')->nullable()->after('payment_submitted_at');
        });
    }

    public function down(): void
    {
        Schema::table('membership_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn([
                'access_token',
                'account_setup_token',
                'account_setup_token_expires_at',
                'payment_status',
                'payment_submitted_at',
                'payment_verified_at',
            ]);
        });
    }
};
