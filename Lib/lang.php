<?php
/**
 * COmanage Registry Self-Service Renewal Plugin Language File
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

global $cm_lang, $cm_texts;

$cm_self_service_renewal_plugin_texts['en_US'] = array(
  // Controller / model titles
  'ct.co_self_service_renewal_plugins.1'  => 'Self-Service Renewal Widget',
  'ct.co_self_service_renewal_plugins.pl' => 'Self-Service Renewal Widgets',

  // Admin config field labels
  'pl.selfservicerenewal.fd.name'                        => 'Rule Name',
  'pl.selfservicerenewal.fd.name.desc'                   => 'Human-readable label for this rule (e.g. "COU A policy"). Shown in the admin rule list; members never see it.',
  'pl.selfservicerenewal.fd.rules_for_widget'            => 'Renewal rules for this widget',
  'pl.selfservicerenewal.fd.editing_now'                 => 'editing now',
  'pl.selfservicerenewal.fd.add_rule'                    => 'Add another renewal rule',
  'pl.selfservicerenewal.fd.new_rule'                    => 'New rule',
  'pl.selfservicerenewal.fd.delete_confirm'              => 'Delete this renewal rule? Any role that was only eligible via this rule will stop appearing in the widget.',
  'pl.selfservicerenewal.fd.renewable_statuses'          => 'Renewable Statuses',
  'pl.selfservicerenewal.fd.renewable_statuses.desc'     => 'Roles whose status matches one of these values will appear in the renewal widget. Hold Ctrl/Cmd to select multiple.',
  'pl.selfservicerenewal.fd.renewal_window_days'         => 'Renewal Window (Days)',
  'pl.selfservicerenewal.fd.renewal_window_days.desc'    => 'A role is eligible for self-renewal only if it has been in a renewable status for no more than this many days. Set to 0 for no time limit.',
  'pl.selfservicerenewal.fd.extension_mode'              => 'Extension Mode',
  'pl.selfservicerenewal.fd.extension_mode.desc'         => '"Extend from current expiry" adds the extension duration to the existing valid_through date. "Extend from now" adds the extension duration to the current date. If the role has no valid_through, "Extend from now" is used regardless.',
  'pl.selfservicerenewal.fd.extension_mode.from_vt'     => 'Extend from current expiry (valid_through + N days)',
  'pl.selfservicerenewal.fd.extension_mode.from_now'    => 'Extend from now (today + N days)',
  'pl.selfservicerenewal.fd.extension_duration_days'     => 'Extension Duration (Days)',
  'pl.selfservicerenewal.fd.extension_duration_days.desc' => 'Number of days to add when computing the new valid_through date.',
  'pl.selfservicerenewal.fd.resulting_status'            => 'Status After Renewal',
  'pl.selfservicerenewal.fd.resulting_status.desc'       => 'The role status after a successful renewal. Typically "Active".',
  'pl.selfservicerenewal.fd.scope_type'                  => 'Scope',
  'pl.selfservicerenewal.fd.scope_type.desc'             => 'Restrict which roles are eligible. "All roles in CO" covers every role regardless of COU or affiliation.',
  'pl.selfservicerenewal.fd.scope_type.co'               => 'All roles in CO',
  'pl.selfservicerenewal.fd.scope_type.cou'              => 'Roles in specific COU only',
  'pl.selfservicerenewal.fd.scope_type.affiliation'      => 'Roles with specific affiliation only',
  'pl.selfservicerenewal.fd.cou_id'                      => 'Restrict to COU',
  'pl.selfservicerenewal.fd.cou_id.desc'                 => 'Only roles belonging to this COU are eligible (requires Scope = specific COU).',
  'pl.selfservicerenewal.fd.affiliation'                 => 'Restrict to Affiliation',
  'pl.selfservicerenewal.fd.affiliation.desc'            => 'Only roles with this affiliation are eligible (requires Scope = specific affiliation).',
  'pl.selfservicerenewal.fd.require_tandc'               => 'Require T&C Re-acceptance',
  'pl.selfservicerenewal.fd.require_tandc.desc'          => 'If checked, the user must review and re-accept the selected Terms and Conditions before renewal completes.',
  'pl.selfservicerenewal.fd.tandc'                       => 'Terms and Conditions',
  'pl.selfservicerenewal.fd.tandc.desc'                  => 'Select the T&C document the user must re-accept. Only active T&C for this CO are listed.',
  'pl.selfservicerenewal.fd.success_message'             => 'Success Message (optional)',
  'pl.selfservicerenewal.fd.success_message.desc'        => 'Custom message shown after a successful renewal. Leave blank for the default message.',
  'pl.selfservicerenewal.fd.ineligible_message'          => 'Ineligibility Message (optional)',
  'pl.selfservicerenewal.fd.ineligible_message.desc'     => 'Custom message shown when a role cannot be renewed. Leave blank for the default error message.',
  'pl.selfservicerenewal.fd.notify_on_renewal'           => 'Send Notification Email',
  'pl.selfservicerenewal.fd.notify_on_renewal.desc'      => 'Send a notification email to the CO Person when their role is renewed.',
  'pl.selfservicerenewal.fd.message_template'            => 'Notification Message Template',
  'pl.selfservicerenewal.fd.message_template.desc'       => 'Message template used for renewal notifications. Available substitutions: ORIG_EXPIRY, NEW_EXPIRY, ROLE_ID.',

  // Admin config warnings
  'pl.selfservicerenewal.warn.scope'    => 'Note: roles not covered by this configuration are completely unaffected by this widget.',

  // User-facing display strings
  'pl.selfservicerenewal.display.title'         => 'Role Renewals',
  'pl.selfservicerenewal.display.no_eligible'   => 'You have no roles eligible for self-renewal at this time.',
  'pl.selfservicerenewal.display.role_label'    => 'Role',
  'pl.selfservicerenewal.display.status_label'  => 'Status',
  'pl.selfservicerenewal.display.expiry_label'  => 'Current Expiry',
  'pl.selfservicerenewal.display.new_expiry'    => 'New Expiry After Renewal',
  'pl.selfservicerenewal.display.renew_btn'     => 'Renew',
  'pl.selfservicerenewal.display.cou_label'     => 'COU',
  'pl.selfservicerenewal.display.affil_label'   => 'Affiliation',

  // T&C review page
  'pl.selfservicerenewal.tc.title'              => 'Review Terms and Conditions',
  'pl.selfservicerenewal.tc.intro'              => 'To complete your role renewal you must review and accept the following Terms and Conditions.',
  'pl.selfservicerenewal.tc.body_label'         => 'Terms and Conditions',
  'pl.selfservicerenewal.tc.agree_btn'          => 'I Accept — Renew My Role',
  'pl.selfservicerenewal.tc.cancel_btn'         => 'Cancel',
  'pl.selfservicerenewal.tc.url_intro'          => 'Please review the Terms and Conditions at the link below before accepting.',
  'pl.selfservicerenewal.tc.view_link'          => 'View Terms and Conditions',

  // Success / failure messages
  'pl.selfservicerenewal.rs.success'            => 'Your role has been renewed. New expiry: %1$s',
  'pl.selfservicerenewal.rs.renewed'            => 'Self-service renewal: status %1$s → %2$s; valid_through %3$s → %4$s%5$s',
  'pl.selfservicerenewal.rs.tandc_note'         => '; T&C id=%1$s accepted',

  // Error messages
  'pl.selfservicerenewal.er.config'             => 'This renewal widget is not yet configured by an administrator.',
  'pl.selfservicerenewal.er.notfound'           => 'The requested role could not be found.',
  'pl.selfservicerenewal.er.notowner'           => 'You may only renew your own roles.',
  'pl.selfservicerenewal.er.scope'              => 'This role is not within the configured renewal scope.',
  'pl.selfservicerenewal.er.status'             => 'This role\'s current status is not eligible for self-renewal.',
  'pl.selfservicerenewal.er.window'             => 'The renewal window for this role has closed (expired %1$s).',
  'pl.selfservicerenewal.er.novalidthrough'     => 'Cannot compute a new expiry date for this role.',
  'pl.selfservicerenewal.er.tc_required'        => 'You must accept the Terms and Conditions to complete renewal.',
  'pl.selfservicerenewal.er.invalid_role'       => 'No role was specified.',
  'pl.selfservicerenewal.er.no_rules'           => 'At least one renewal rule is required.',
);
