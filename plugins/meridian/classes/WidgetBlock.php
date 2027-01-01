<?php

/**
 * One sidebar block of this theme, so that OJS lists it with the other blocks.
 */

namespace Meridian;

if (!class_exists('Meridian\BlockBase', false)) {
    if (class_exists('\PKP\plugins\BlockPlugin')) class_alias('\PKP\plugins\BlockPlugin', 'Meridian\BlockBase');
    else { \import('lib.pkp.classes.plugins.BlockPlugin'); class_alias('\BlockPlugin', 'Meridian\BlockBase'); }
}

class WidgetBlock extends BlockBase
{
    private $mdId, $mdLabel, $mdWidgets;

    public function __construct($id, $label, $widgets, $path)
    {
        $this->mdId = $id; $this->mdLabel = $label; $this->mdWidgets = $widgets; $this->pluginPath = $path; $this->pluginCategory = 'blocks';
        parent::__construct();
    }
    public function getName() { return Widgets::PREFIX . $this->mdId; }
    public function getDisplayName() { return $this->mdLabel; }
    public function getDescription() { return 'Meridian Theme: ' . $this->mdLabel; }
    public function getHideManagement() { return true; }
    public function getEnabled($contextId = null) { return true; }
    public function getSeq() { return 0; }
    public function getContents($templateMgr, $request = null) { return $this->mdWidgets->html($this->mdId); }
}
