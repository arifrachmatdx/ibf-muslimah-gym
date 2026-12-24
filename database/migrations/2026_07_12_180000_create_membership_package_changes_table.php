<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_package_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('membership_registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('from_type');
            $table->string('from_package_slug');
            $table->string('from_package_name');
            $table->unsignedInteger('from_package_price');
            $table->boolean('from_with_pt')->default(false);

            $table->string('to_type');
            $table->string('to_package_slug');
            $table->string('to_package_name');
            $table->unsignedInteger('to_package_price');
            $table->boolean('to_with_pt')->default(false);

            $table->string('status')->default('pending');
            $table->string('payment_status')->default('submitted');
            $table->string('payment_proof_path')->nullable();
            $table->timestamp('payment_submitted_at')->nullable();
            $table->timestamp('payment_verified_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['payment_status', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_package_changes');
    }
};
