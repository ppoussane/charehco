<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Site-wide switches the admin can change without touching .env.
 */
class Site
{
    public const SHOW_PROJECTS = 'site.show_projects';

    /**
     * Whether visitors see the Projects pages, menu links and home page
     * section. Off until the admin turns it on in Content → Projects; the
     * site leads with competitions until there are strong projects to show.
     */
    public static function showsProjects(): bool
    {
        return (bool) Setting::get(self::SHOW_PROJECTS, false);
    }

    public static function showProjects(bool $show): void
    {
        Setting::put(self::SHOW_PROJECTS, $show);
    }
}
