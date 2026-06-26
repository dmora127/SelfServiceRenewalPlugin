<?php
/**
 * COmanage Registry Self-Service Renewal Plugin Display View
 *
 * Shows the currently logged-in user's roles that are eligible for
 * self-renewal, along with a Renew button for each.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

// $vv_roles     : array of role records merged with ssr_eligibility sub-arrays
// $vv_widget_id : CoSelfServiceRenewalPlugin.id
// $vv_config    : plugin config

$widgetId = isset($vv_widget_id) ? (int)$vv_widget_id : 0;
$divId    = isset($vv_config['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'])
            ? (int)$vv_config['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id']
            : 0;
?>

<div id="ssr-widget-<?php print $divId; ?>" class="cm-ssw ssr-roles-widget">

  <?php // Flash messages are rendered by the layout, but add a local slot too ?>

  <?php if (empty($vv_roles)): ?>
    <p class="ssr-none"><?php print _txt('pl.selfservicerenewal.display.no_eligible'); ?></p>
  <?php else: ?>

    <table class="ssr-roles-table ui-widget" id="ssr-roles-<?php print $divId; ?>">
      <thead>
        <tr>
          <th><?php print _txt('pl.selfservicerenewal.display.role_label'); ?></th>
          <th><?php print _txt('pl.selfservicerenewal.display.status_label'); ?></th>
          <th><?php print _txt('pl.selfservicerenewal.display.expiry_label'); ?></th>
          <th><?php print _txt('pl.selfservicerenewal.display.new_expiry'); ?></th>
          <th><?php print _txt('op.action'); ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($vv_roles as $entry): ?>
          <?php
            $role        = $entry['CoPersonRole'];
            $eligibility = $entry['ssr_eligibility'];

            // Build a human-readable role description
            $roleDesc = '';
            if (!empty($entry['Cou']['name'])) {
              $roleDesc .= h($entry['Cou']['name']) . ' / ';
            }
            if (!empty($role['affiliation'])) {
              $roleDesc .= h(_txt('en.affiliation', null, $role['affiliation']));
            }
            if (!empty($role['title'])) {
              $roleDesc .= (!empty($roleDesc) ? ' — ' : '') . h($role['title']);
            }
            if (empty($roleDesc)) {
              $roleDesc = '#' . h($role['id']);
            }

            $currentExpiry = !empty($role['valid_through'])
                             ? h($role['valid_through'])
                             : _txt('fd.none');

            $newExpiry     = $eligibility['eligible']
                             ? h($eligibility['new_valid_through'])
                             : '—';
          ?>
          <tr>
            <td><?php print $roleDesc; ?></td>
            <td><?php print h(_txt('en.status', null, $role['status'])); ?></td>
            <td><?php print $currentExpiry; ?></td>
            <td><?php print $newExpiry; ?></td>
            <td>
              <?php if ($eligibility['eligible']): ?>
                <?php
                  // POST form for the renew action.
                  // CakePHP's Form helper auto-includes a CSRF token.
                  $renewUrl = array(
                    'plugin'     => 'self_service_renewal_plugin',
                    'controller' => 'co_self_service_renewal_plugins',
                    'action'     => 'renew',
                    $widgetId,
                  );
                ?>
                <?php print $this->Form->create('CoSelfServiceRenewalPlugin', array(
                  'url'    => $renewUrl,
                  'style'  => 'display:inline',
                )); ?>
                <?php print $this->Form->hidden('role_id', array('value' => $role['id'])); ?>
                <?php $ssrCfg = !empty($entry['ssr_config']) ? $entry['ssr_config'] : array(); ?>
                <?php print $this->Form->hidden('config_id',
                  array('value' => !empty($ssrCfg['id']) ? (int)$ssrCfg['id'] : 0)); ?>
                <button type="submit" class="btn btn-primary btn-sm ssr-renew-btn">
                  <?php print _txt('pl.selfservicerenewal.display.renew_btn'); ?>
                </button>
                <?php print $this->Form->end(); ?>
              <?php else: ?>
                <span class="ssr-ineligible" title="<?php print h($eligibility['reason_text']); ?>">
                  —
                </span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  <?php endif; ?>
</div>

<style>
  .ssr-roles-widget,
  .ssr-roles-widget * { color: #000; }
  .ssr-roles-table { width: 100%; border-collapse: collapse; }
  .ssr-roles-table th,
  .ssr-roles-table td { padding: 6px 10px; border-bottom: 1px solid #ddd; vertical-align: middle; color: #000; }
  .ssr-roles-table th  { background: #f5f5f5; font-weight: bold; color: #000; }
  .ssr-renew-btn       { cursor: pointer; }
  .ssr-ineligible      { color: #000; font-style: italic; }
  .ssr-none            { color: #000; padding: 10px 0; }
</style>
