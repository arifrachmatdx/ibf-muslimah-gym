<?php

use App\Models\MembershipRegistration;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_registration_id')->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('package_slug');
            $table->string('package_name');
            $table->unsignedInteger('package_price');
            $table->boolean('with_pt')->default(false);
            $table->string('status')->default('active');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'type', 'status']);
        });

        Schema::table('membership_package_changes', function (Blueprint $table) {
            $table->string('request_type')->default('change')->after('user_id');
            $table->foreignId('target_member_package_id')
                ->nullable()
                ->after('request_type')
                ->constrained('member_packages')
                ->nullOnDelete();

            $table->string('from_type')->nullable()->change();
            $table->string('from_package_slug')->nullable()->change();
            $table->string('from_package_name')->nullable()->change();
            $table->unsignedInteger('from_package_price')->nullable()->change();
            $table->boolean('from_with_pt')->nullable()->change();
        });

        $registrations = MembershipRegistration::query()
            ->where('payment_status', MembershipRegistration::PAYMENT_VERIFIED)
            ->where('status', MembershipRegistration::STATUS_APPROVED)
            ->whereNotNull('user_id')
            ->get();

        foreach ($registrations as $registration) {
            DB::table('member_packages')->insert([
                'user_id' => $registration->user_id,
                'membership_registration_id' => $registration->id,
                'type' => $registration->type,
                'package_slug' => $registration->package_slug,
                'package_name' => $registration->package_name,
                'package_price' => $registration->package_price,
                'with_pt' => (bool) $registration->with_pt,
                'status' => 'active',
                'starts_at' => $registration->payment_verified_at ?? $registration->created_at,
                'ends_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('membership_package_changes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('target_member_package_id');
            $table->dropColumn('request_type');
        });

        Schema::dropIfExists('member_packages');
    }
};
