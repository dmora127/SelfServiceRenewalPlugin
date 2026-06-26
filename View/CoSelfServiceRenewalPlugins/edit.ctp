<?php
/**
 * COmanage Registry Self-Service Renewal Plugin Admin Edit View
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

// Standard COmanage edit.ctp pattern (same boilerplate as EmailAddressWidget)
$model = $this->name;
$req   = Inflector::singularize($model);

$params = array();
$params['title'] = $title_for_layout;

if (!empty($this->plugin)) {
  if (file_exists(APP . "Plugin/" . $this->plugin . "/View/" . $model . "/buttons.inc")) {
    include(APP . "Plugin/" . $this->plugin . "/View/" . $model . "/buttons.inc");
  } elseif (file_exists(LOCAL . "Plugin/" . $this->plugin . "/View/" . $model . "/buttons.inc")) {
    include(LOCAL . "Plugin/" . $this->plugin . "/View/" . $model . "/buttons.inc");
  }
}
print $this->element("pageTitleAndButtons", $params);

$submit_label = _txt('op.save');
print $this->Form->create($req, array('inputDefaults' => array('label' => false, 'div' => false)));

if (!empty($this->plugin)) {
  if (file_exists(APP . "Plugin/" . $this->plugin . "/View/" . $model . "/fields.inc")) {
    include(APP . "Plugin/" . $this->plugin . "/View/" . $model . "/fields.inc");
  } elseif (file_exists(LOCAL . "Plugin/" . $this->plugin . "/View/" . $model . "/fields.inc")) {
    include(LOCAL . "Plugin/" . $this->plugin . "/View/" . $model . "/fields.inc");
  }
}
print $this->Form->end();
