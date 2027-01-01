<?php

/**
 * Meridian Theme. Entry point for OJS 3.2 and 3.3.
 * OJS 3.4 and later load MeridianPlugin.php directly.
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

if (!function_exists('import')) {
    // OJS 3.5: only its install tool comes here
    require_once(__DIR__ . '/MeridianPlugin.php');
    return new \APP\plugins\themes\meridian\MeridianThemePlugin();
}

require_once(__DIR__ . '/MeridianThemePlugin.inc.php');

return new MeridianThemePlugin();
