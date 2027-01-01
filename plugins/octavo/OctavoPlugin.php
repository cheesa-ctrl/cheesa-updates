<?php

/**
 * @class OctavoPlugin
 * @brief Octavo Theme for OJS 3.4 and 3.5. The code itself is in classes/Core.php.
 *
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace APP\plugins\themes\octavo;

require_once(__DIR__ . '/classes/Core.php');

/** The class named in version.xml, which OJS 3.2 and 3.3 use as well. */
class OctavoThemePlugin extends \PKP\plugins\ThemePlugin
{
    use \Octavo\Core;
}

/** The name OJS 3.4 and later look for in this folder. */
class OctavoPlugin extends OctavoThemePlugin
{
}
