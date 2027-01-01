<?php

/**
 * Octavo Theme. Entry point for OJS 3.2 and 3.3.
 * OJS 3.4 and later load OctavoPlugin.php directly.
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

if (!function_exists('import')) {
    // OJS 3.5: only its install tool comes here
    require_once(__DIR__ . '/OctavoPlugin.php');
    return new \APP\plugins\themes\octavo\OctavoThemePlugin();
}

require_once(__DIR__ . '/OctavoThemePlugin.inc.php');

return new OctavoThemePlugin();
