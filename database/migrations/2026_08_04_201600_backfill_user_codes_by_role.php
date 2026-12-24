<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasColumn('users', 'code')) {
            return;
        }

        $users = User::query()->with('roles')->orderBy('id')->get();
        $counters = [];

        foreach ($users as $user) {
            $prefix = User::prefixForRoles($user->getRoleNames()->all());
            $current = (string) ($user->code ?? '');

            if ($current !== '' && ! str_starts_with($current, 'USR-') && str_starts_with($current, $prefix.'-')) {
                continue;
            }

            $dateKey = $user->created_at
                ? $user->created_at->copy()->timezone(config('app.timezone'))->format('Ymd')
                : now()->format('Ymd');

            $key = $prefix.'-'.$dateKey;
            $counters[$key] = ($counters[$key] ?? 0) + 1;
            $code = sprintf('%s-%s-%03d', $prefix, $dateKey, $counters[$key]);

            // Avoid collisions with already-correct codes on the same day.
            while (DB::table('users')->where('code', $code)->where('id', '!=', $user->id)->exists()) {
                $counters[$key]++;
                $code = sprintf('%s-%s-%03d', $prefix, $dateKey, $counters[$key]);
            }

            DB::table('users')->where('id', $user->id)->update(['code' => $code]);
        }
    }

    public function down(): void
    {
        // Irreversible role-based backfill.
    }
};
