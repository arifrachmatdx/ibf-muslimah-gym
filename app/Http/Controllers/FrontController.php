<?php

namespace App\Http\Controllers;

use App\Models\Trainer;
use App\Services\PublicScheduleService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class FrontController extends Controller
{
    public function home(): View
    {
        return view('front.pages.home', [
            'title' => 'IBF Muslimah Gym — Home',
            'metaDescription' => config('lbf.description'),
            'hasRevolutionSlider' => true,
            'types' => config('membership.types'),
            'gymPackages' => config('membership.packages.gym'),
            'workoutPackages' => config('membership.packages.workout'),
            'trainers' => $this->activeTrainers()->take(3),
        ]);
    }

    public function about(): View
    {
        return $this->page('about', 'Tentang — IBF Muslimah Gym');
    }

    public function schedule(PublicScheduleService $schedules): View
    {
        $payload = $schedules->forPublicPage();

        return view('front.pages.schedule', [
            'title' => 'Jadwal — IBF Muslimah Gym',
            'metaDescription' => 'Jadwal kelas Gym dan Workout IBF Muslimah.',
            'types' => config('membership.types'),
            'days' => $payload['days'],
            'hasAnySchedule' => true,
            'weekLabel' => $payload['week_label'],
            'programs' => $payload['programs'],
            'gymHours' => $payload['gym_hours'] ?? null,
        ]);
    }

    public function trainer(): View
    {
        return view('front.pages.trainer', [
            'title' => 'Pelatih — IBF Muslimah Gym',
            'metaDescription' => 'Kenali personal trainer IBF Muslimah yang siap mendampingi latihan Anda.',
            'trainers' => $this->activeTrainers(),
        ]);
    }

    public function contact(): View
    {
        return $this->page('contact', 'Kontak — IBF Muslimah Gym');
    }

    private function page(string $view, string $title): View
    {
        return view('front.pages.'.$view, [
            'title' => $title,
            'metaDescription' => config('lbf.description'),
        ]);
    }

    private function activeTrainers(): Collection
    {
        return Trainer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
