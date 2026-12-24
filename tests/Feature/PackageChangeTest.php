<?php

namespace Tests\Feature;

use App\Models\MemberPackage;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use App\Models\User;
use App\Services\PackageChangeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesTestAccounts;
use Tests\TestCase;

class PackageChangeTest extends TestCase
{
    use CreatesTestAccounts;
    use RefreshDatabase;

    private function seedActiveGymPackage(User $user): MemberPackage
    {
        $registration = $user->membershipRegistration;
        $this->assertNotNull($registration);

        $registration->update([
            'type' => 'gym',
            'package_slug' => 'gym-monthly',
            'package_name' => 'Per Bulan',
            'package_price' => 249000,
            'with_pt' => false,
            'payment_status' => MembershipRegistration::PAYMENT_VERIFIED,
            'status' => MembershipRegistration::STATUS_APPROVED,
            'payment_verified_at' => now(),
        ]);

        MemberPackage::query()->where('user_id', $user->id)->delete();
        MembershipPackageChange::query()->where('user_id', $user->id)->delete();

        return MemberPackage::create([
            'user_id' => $user->id,
            'membership_registration_id' => $registration->id,
            'type' => 'gym',
            'package_slug' => 'gym-monthly',
            'package_name' => 'Per Bulan',
            'package_price' => 249000,
            'with_pt' => false,
            'status' => MemberPackage::STATUS_ACTIVE,
            'starts_at' => now(),
        ]);
    }

    public function test_member_can_submit_and_admin_can_verify_package_change_same_month(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = $this->makeMemberUser();
        $active = $this->seedActiveGymPackage($user);

        Storage::disk('local')->put('tmp/package-change-proofs/proof.jpg', 'fake-image');

        $service = app(PackageChangeService::class);

        $change = $service->submitChange(
            $user,
            $active->id,
            'gym',
            'gym-visit',
            false,
            'tmp/package-change-proofs/proof.jpg'
        );

        $this->assertTrue($change->isAwaitingReview());
        $this->assertSame(MembershipPackageChange::REQUEST_CHANGE, $change->request_type);
        $this->assertSame('gym-monthly', $active->fresh()->package_slug);

        $service->verify($change->fresh());

        $this->assertSame(MemberPackage::STATUS_REPLACED, $active->fresh()->status);
        $this->assertTrue(
            MemberPackage::query()
                ->where('user_id', $user->id)
                ->active()
                ->where('package_slug', 'gym-visit')
                ->exists()
        );
        $this->assertSame(MembershipPackageChange::STATUS_APPROVED, $change->fresh()->status);
        $this->assertSame('gym-visit', $user->membershipRegistration->fresh()->package_slug);
    }

    public function test_member_can_add_package_of_other_type(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $user = $this->makeMemberUser();
        $this->seedActiveGymPackage($user);

        Storage::disk('local')->put('tmp/package-change-proofs/proof-add.jpg', 'fake-image');

        $service = app(PackageChangeService::class);

        $change = $service->submitAdd(
            $user,
            'workout',
            'workout-monthly',
            false,
            'tmp/package-change-proofs/proof-add.jpg'
        );

        $this->assertTrue($change->isAddRequest());
        $this->assertNull($change->from_package_slug);

        $service->verify($change->fresh());

        $active = $service->activePackagesFor($user);
        $this->assertCount(2, $active);
        $this->assertTrue($active->contains(fn (MemberPackage $pkg) => $pkg->type === 'gym'));
        $this->assertTrue($active->contains(fn (MemberPackage $pkg) => $pkg->type === 'workout'));
    }

    public function test_cannot_add_package_when_type_already_active(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = $this->makeMemberUser();
        $this->seedActiveGymPackage($user);

        Storage::disk('local')->put('tmp/package-change-proofs/proof-add-dup.jpg', 'fake');

        $this->expectException(ValidationException::class);

        app(PackageChangeService::class)->submitAdd(
            $user,
            'gym',
            'gym-visit',
            false,
            'tmp/package-change-proofs/proof-add-dup.jpg'
        );
    }

    public function test_cannot_change_package_in_different_month(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = $this->makeMemberUser();
        $active = $this->seedActiveGymPackage($user);
        $active->update(['starts_at' => now()->startOfMonth()->subDay()]);

        Storage::disk('local')->put('tmp/package-change-proofs/proof-old.jpg', 'fake');

        $this->expectException(ValidationException::class);

        app(PackageChangeService::class)->submitChange(
            $user,
            $active->id,
            'gym',
            'gym-visit',
            false,
            'tmp/package-change-proofs/proof-old.jpg'
        );
    }

    public function test_cannot_submit_same_active_package_as_change(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $user = $this->makeMemberUser();
        $active = $this->seedActiveGymPackage($user);

        Storage::disk('local')->put('tmp/package-change-proofs/proof2.jpg', 'fake');

        $this->expectException(ValidationException::class);

        app(PackageChangeService::class)->submitChange(
            $user,
            $active->id,
            'gym',
            'gym-monthly',
            false,
            'tmp/package-change-proofs/proof2.jpg'
        );
    }

    public function test_active_package_for_type_resolves_dual_packages(): void
    {
        $user = $this->makeMemberUser();
        $registration = $user->membershipRegistration;
        $this->assertNotNull($registration);

        MemberPackage::query()->where('user_id', $user->id)->delete();

        MemberPackage::create([
            'user_id' => $user->id,
            'membership_registration_id' => $registration->id,
            'type' => 'gym',
            'package_slug' => 'gym-monthly',
            'package_name' => 'Per Bulan',
            'package_price' => 249000,
            'with_pt' => false,
            'status' => MemberPackage::STATUS_ACTIVE,
            'starts_at' => now(),
        ]);

        MemberPackage::create([
            'user_id' => $user->id,
            'membership_registration_id' => $registration->id,
            'type' => 'workout',
            'package_slug' => 'workout-monthly',
            'package_name' => 'Per Bulan',
            'package_price' => 599000,
            'with_pt' => false,
            'status' => MemberPackage::STATUS_ACTIVE,
            'starts_at' => now(),
        ]);

        $service = app(PackageChangeService::class);

        $this->assertSame('gym', $service->activePackageForType($user, 'gym')?->type);
        $this->assertSame('workout', $service->activePackageForType($user, 'workout')?->type);
        $this->assertNull($service->activePackageForType($user, 'unknown'));
        $this->assertCount(0, $service->availableTypesForAdd($user));
    }
}
