<?php

namespace App\Shared\Services;

use App\Shared\Models\Setting;

class SettingService
{
    /**
     * Get all settings for a specific group.
     *
     * @param string $group The settings group name
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getSettingsByGroup(string $group)
    {
        return Setting::where('group', $group)->get();
    }

    /**
     * Get all settings grouped by their group key.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getAllSettings()
    {
        return Setting::all()->groupBy('group');
    }

    /**
     * Update multiple settings by key-value pairs.
     *
     * @param array $settings Associative array of setting keys and values
     *
     * @return bool
     */
    public function updateSettings(array $settings): bool
    {
        foreach ($settings as $key => $value) {
            Setting::set($key, $value);
        }

        return true;
    }
}
