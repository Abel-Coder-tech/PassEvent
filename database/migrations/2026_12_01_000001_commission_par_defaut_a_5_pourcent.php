<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Le taux de commission PaxEvent par défaut passe de 10 % à 5 %. Les taux
// propres à un organisateur, un événement ou un lot ne changent pas.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => 'commission_defaut'],
            ['value' => '5', 'updated_at' => now(), 'created_at' => now()],
        );
        Cache::forget('setting.commission_defaut');
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'commission_defaut')->update(['value' => '10', 'updated_at' => now()]);
        Cache::forget('setting.commission_defaut');
    }
};
