<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (SiteSetting::policyDefaults() as $row) {
            if (! DB::table('site_settings')->where('key', $row['key'])->exists()) {
                DB::table('site_settings')->insert($row + ['created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', array_keys(SiteSetting::POLICIES))->delete();
    }
};
