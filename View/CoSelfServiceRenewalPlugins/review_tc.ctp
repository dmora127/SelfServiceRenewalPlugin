<?php
/**
 * COmanage Registry Self-Service Renewal Plugin – T&C Review View
 *
 * Shown between the Renew click and the final renewal when T&C
 * re-acceptance is required.  Displays the T&C text (or link) and a
 * confirmation button that re-posts to the renew action with tc_confirmed=1.
 *
 * Template variables injected by the controller:
 *   $vv_eligibility  array   Eligibility result from checkEligibility()
 *   $vv_tandc        array   CoTermsAndConditions record (may be null)
 *   $vv_role_id      int     CoPersonRole.id being renewed
 *   $vv_widget_id    int     CoSelfServiceRenewalPlugin.id
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

$widgetId = isset($vv_widget_id) ? (int)$vv_widget_id : 0;
$roleId   = isset($vv_role_id)   ? (int)$vv_role_id   : 0;

// Breadcrumbs (minimal — this is a transient step, not a browseable page)
print $this->element('coCrumb');
$this->Html->addCrumb(_txt('pl.selfservicerenewal.tc.title'));

$params = array('title' => _txt('pl.selfservicerenewal.tc.title'));
print $this->element('pageTitleAndButtons', $params);

$renewUrl = array(
  'plugin'     => 'self_service_renewal_plugin',
  'controller' => 'co_self_service_renewal_plugins',
  'action'     => 'renew',
  $widgetId,
);

$cancelUrl = array(
  'plugin'     => null,
  'controller' => 'co_dashboards',
  'action'     => 'dashboard',
  'co'         => $cur_co['Co']['id'],
);
?>

<div class="ssr-tc-review">

  <p><?php print _txt('pl.selfservicerenewal.tc.intro'); ?></p>

  <?php if (!empty($vv_tandc['CoTermsAndConditions'])): ?>
    <?php $tc = $vv_tandc['CoTermsAndConditions']; ?>

    <div class="ssr-tc-title">
      <strong><?php print _txt('pl.selfservicerenewal.tc.body_label'); ?>:</strong>
      <?php print h($tc['description']); ?>
    </div>

    <?php if (!empty($tc['url'])): ?>
      <div class="ssr-tc-content">
        <p><?php print _txt('pl.selfservicerenewal.tc.url_intro'); ?></p>
        <p>
          <?php print $this->Html->link(
            _txt('pl.selfservicerenewal.tc.view_link'),
            h($tc['url']),
            array('target' => '_blank', 'class' => 'spin')
          ); ?>
        </p>
      </div>
    <?php elseif (!empty($tc['body'])): ?>
      <div class="ssr-tc-content well">
        <?php print nl2br(h($tc['body'])); ?>
      </div>
    <?php endif; ?>

  <?php endif; ?>

  <!-- Confirm form: posts tc_confirmed=1 back to the renew action -->
  <?php print $this->Form->create('CoSelfServiceRenewalPlugin', array('url' => $renewUrl)); ?>
  <?php print $this->Form->hidden('role_id',      array('value' => $roleId)); ?>
  <?php print $this->Form->hidden('config_id',
    array('value' => isset($vv_config_id) ? (int)$vv_config_id : 0)); ?>
  <?php print $this->Form->hidden('tc_confirmed', array('value' => '1')); ?>

  <div class="ssr-tc-buttons">
    <button type="submit" class="btn btn-primary">
      <?php print _txt('pl.selfservicerenewal.tc.agree_btn'); ?>
    </button>
    <?php print $this->Form->end(); ?>
    &nbsp;
    <?php print $this->Html->link(
      _txt('pl.selfservicerenewal.tc.cancel_btn'),
      $cancelUrl,
      array('class' => 'btn btn-default')
    ); ?>
  </div>

</div>

<style>
  .ssr-tc-review      { max-width: 800px; }
  .ssr-tc-title       { margin: 1em 0 0.5em; font-size: 1.05em; }
  .ssr-tc-content     { margin: 1em 0; padding: 1em; background: #f9f9f9;
                        border: 1px solid #ddd; max-height: 400px; overflow-y: auto; }
  .ssr-tc-buttons     { margin-top: 1.5em; }
</style>
