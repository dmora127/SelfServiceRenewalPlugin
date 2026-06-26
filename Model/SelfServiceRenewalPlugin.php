<?php
/**
 * COmanage Registry Self-Service Renewal Plugin Model (thin redirect)
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

App::uses('SelfServiceRenewalPluginAppModel', 'SelfServiceRenewalPlugin.Model');

class SelfServiceRenewalPlugin extends SelfServiceRenewalPluginAppModel {
  public $name = "SelfServiceRenewalPlugin";

  // Required by COmanage plugin loader — tells loadAvailablePlugins()
  // this plugin is a dashboard widget.
  public $cmPluginType = "dashboardwidget";

  // This plugin does not define menu items, searchable models, or
  // cross-model FKs, so the corresponding hooks are intentionally omitted.
}
