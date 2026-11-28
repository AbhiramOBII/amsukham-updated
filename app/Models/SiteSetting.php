<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value', 'type', 'group', 'label'];

    /**
     * Policy pages editable from Admin > Settings. Key => [label, default content view].
     */
    public const POLICIES = [
        'policy_refund' => ['Refund & Return Policy', 'pages.policies.refund'],
        'policy_privacy' => ['Privacy Policy', 'pages.policies.privacy'],
        'policy_terms' => ['Terms of Service', 'pages.policies.terms'],
    ];

    /** Setting rows for the policy pages (empty value = show default content). */
    public static function policyDefaults(): array
    {
        $rows = [];
        foreach (self::POLICIES as $key => [$label]) {
            $rows[] = ['key' => $key, 'value' => null, 'type' => 'richtext', 'group' => 'policies', 'label' => $label];
        }

        return $rows;
    }

    public static function get($key, $default = null)
    {
        return Cache::remember("site_setting_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    public static function set($key, $value, $type = 'text', $group = 'general', $label = null)
    {
        $setting = static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'group' => $group, 'label' => $label ?? ucwords(str_replace('_', ' ', $key))]
        );
        Cache::forget("site_setting_{$key}");
        return $setting;
    }

    public static function getByGroup($group)
    {
        return static::where('group', $group)->get();
    }

    public static function getAllGrouped()
    {
        return static::all()->groupBy('group');
    }

    public static function clearCache()
    {
        $settings = static::all();
        foreach ($settings as $setting) {
            Cache::forget("site_setting_{$setting->key}");
        }
    }
}
