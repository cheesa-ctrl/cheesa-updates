<?php

/**
 * One sidebar block of this theme, so that OJS lists it with the other blocks.
 */

namespace Octavo;

if (!class_exists('Octavo\BlockBase', false)) {
    if (class_exists('\PKP\plugins\BlockPlugin')) class_alias('\PKP\plugins\BlockPlugin', 'Octavo\BlockBase');
    else { \import('lib.pkp.classes.plugins.BlockPlugin'); class_alias('\BlockPlugin', 'Octavo\BlockBase'); }
}

class WidgetBlock extends BlockBase
{
    private $ocId, $ocLabel, $ocWidgets;

    public function __construct($id, $label, $widgets, $path)
    {
        $this->ocId = $id; $this->ocLabel = $label; $this->ocWidgets = $widgets; $this->pluginPath = $path; $this->pluginCategory = 'blocks';
        parent::__construct();
    }
    public function getName() { return Widgets::PREFIX . $this->ocId; }
    public function getDisplayName() { return $this->ocLabel; }
    public function getDescription() { return 'Octavo Theme: ' . $this->ocLabel; }
    public function getHideManagement() { return true; }
    public function getEnabled($contextId = null) { return true; }
    public function getSeq() { return 0; }
    public function getContents($templateMgr, $request = null) { return $this->ocWidgets->html($this->ocId); }
}
