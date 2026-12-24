<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\User::class => \App\Policies\UserPolicy::class,
        \App\Models\MembershipRegistration::class => \App\Policies\MembershipRegistrationPolicy::class,
        \App\Models\Trainer::class => \App\Policies\TrainerPolicy::class,
        \App\Models\ClassSchedule::class => \App\Policies\ClassSchedulePolicy::class,
        \App\Models\MemberScheduleBooking::class => \App\Policies\MemberScheduleBookingPolicy::class,
        \App\Models\SessionFeedback::class => \App\Policies\SessionFeedbackPolicy::class,
        \App\Models\MembershipPackageChange::class => \App\Policies\MembershipPackageChangePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
