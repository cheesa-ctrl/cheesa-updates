<?php

/**
 * @class MeridianThemePlugin
 * @brief Meridian Theme for OJS 3.2 and 3.3. The code itself is in classes/Core.php.
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

import('lib.pkp.classes.plugins.ThemePlugin');
require_once(__DIR__ . '/classes/Core.php');

class MeridianThemePlugin extends ThemePlugin {
	use \Meridian\Core;
}
