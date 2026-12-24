<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_registrations', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('gender', 20)->nullable()->after('birth_date');
            $table->unsignedTinyInteger('age')->nullable()->after('gender');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('age');
            $table->unsignedSmallInteger('weight_kg')->nullable()->after('height_cm');
            $table->string('city')->nullable()->after('address');
            $table->string('province')->nullable()->after('city');
            $table->string('postal_code', 10)->nullable()->after('province');
            $table->text('need_for_exercise')->nullable()->after('postal_code');
            $table->string('has_illness', 5)->nullable()->after('need_for_exercise');
            $table->text('illness_description')->nullable()->after('has_illness');
            $table->string('under_doctor_supervision', 5)->nullable()->after('illness_description');
            $table->string('has_injury', 5)->nullable()->after('under_doctor_supervision');
            $table->text('injury_description')->nullable()->after('has_injury');
            $table->string('injury_recurrence', 30)->nullable()->after('injury_description');
            $table->text('previous_sports')->nullable()->after('injury_recurrence');
        });
    }

    public function down(): void
    {
        Schema::table('membership_registrations', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'gender',
                'age',
                'height_cm',
                'weight_kg',
                'city',
                'province',
                'postal_code',
                'need_for_exercise',
                'has_illness',
                'illness_description',
                'under_doctor_supervision',
                'has_injury',
                'injury_description',
                'injury_recurrence',
                'previous_sports',
            ]);
        });
    }
};
