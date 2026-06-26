<?php
/**
 * COmanage Registry Self-Service Renewal Plugin Admin Config Fields
 *
 * Renders ALL rules attached to the current widget as inline "cards" on a
 * single edit page. Admin can add/remove rules without leaving the page, and
 * a single submit persists every change in one batch (the controller handles
 * the batch save via the edit action).
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

$e = false;
if (($this->action == 'add' && $permissions['add'])
    || ($this->action == 'edit' && $permissions['edit'])) {
  $e = true;
}
if (!$e && !$permissions['view']) {
  return false;
}

// Breadcrumbs (derived from the first rule's CoDashboardWidget)
$firstRule = !empty($vv_rules[0]) ? $vv_rules[0] : null;
if (empty($firstRule) && !empty($co_self_service_renewal_plugins[0])) {
  $firstRule = $co_self_service_renewal_plugins[0];
}

print $this->element('coCrumb');

$crumbArgs = array();
$crumbArgs['plugin']     = null;
$crumbArgs['controller'] = 'co_dashboards';
$crumbArgs['action']     = 'index';
$crumbArgs['co']         = $cur_co['Co']['id'];
$this->Html->addCrumb(_txt('ct.co_dashboards.pl'), $crumbArgs);

if (!empty($firstRule['CoDashboardWidget']['co_dashboard_id'])) {
  $crumbArgs = array();
  $crumbArgs['plugin']      = null;
  $crumbArgs['controller']  = 'co_dashboards';
  $crumbArgs['action']      = 'edit';
  $crumbArgs[]              = $firstRule['CoDashboardWidget']['co_dashboard_id'];
  $this->Html->addCrumb(_txt('ct.co_dashboards.1'), $crumbArgs);

  $crumbArgs = array();
  $crumbArgs['plugin']      = null;
  $crumbArgs['controller']  = 'co_dashboard_widgets';
  $crumbArgs['action']      = 'index';
  $crumbArgs['codashboard'] = $firstRule['CoDashboardWidget']['co_dashboard_id'];
  $this->Html->addCrumb(_txt('ct.co_dashboard_widgets.1'), $crumbArgs);

  $desc = filter_var($firstRule['CoDashboardWidget']['description'], FILTER_SANITIZE_SPECIAL_CHARS);
  $this->Html->addCrumb(_txt('op.' . $this->action . '-a', array($desc)));
}

// Shared option sets
$scopeOpts = array(
  'co'          => _txt('pl.selfservicerenewal.fd.scope_type.co'),
  'cou'         => _txt('pl.selfservicerenewal.fd.scope_type.cou'),
  'affiliation' => _txt('pl.selfservicerenewal.fd.scope_type.affiliation'),
);
$modeOpts = array(
  'from_valid_through' => _txt('pl.selfservicerenewal.fd.extension_mode.from_vt'),
  'from_now'           => _txt('pl.selfservicerenewal.fd.extension_mode.from_now'),
);
$resultStatusOpts = array(
  StatusEnum::Active    => _txt('en.status', null, StatusEnum::Active),
  StatusEnum::Approved  => _txt('en.status', null, StatusEnum::Approved),
  StatusEnum::Confirmed => _txt('en.status', null, StatusEnum::Confirmed),
);

$widgetId = !empty($firstRule['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'])
            ? (int)$firstRule['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id']
            : (isset($vv_dwid) ? (int)$vv_dwid : 0);

$rules = !empty($vv_rules) ? $vv_rules : array();

/**
 * Render one rule as a card. $idx is the positional index used to key form
 * fields under data[CoSelfServiceRenewalPlugin][rules][$idx][...]. For the
 * hidden <template> element we pass '__IDX__' as a placeholder that the JS
 * replaces with the next integer when the admin clicks "Add rule".
 */
function ssrRenderRuleCard(
  $idx, $r, $e, $widgetId,
  $scopeOpts, $modeOpts, $resultStatusOpts,
  $vv_statuses, $vv_cous, $vv_affiliations, $vv_tandc_options, $vv_message_templates
) {
  $p = 'data[CoSelfServiceRenewalPlugin][rules][' . $idx . ']';

  $vid      = isset($r['id']) ? $r['id'] : '';
  $vname    = isset($r['name']) ? $r['name'] : '';
  $vscope   = !empty($r['scope_type']) ? $r['scope_type'] : 'co';
  $vcou     = isset($r['cou_id']) ? $r['cou_id'] : '';
  $vaffil   = isset($r['affiliation']) ? $r['affiliation'] : '';
  $vstat    = !empty($r['renewable_statuses'])
              ? array_map('trim', explode(',', $r['renewable_statuses']))
              : array();
  $vwindow  = isset($r['renewal_window_days']) ? $r['renewal_window_days'] : 30;
  $vmode    = !empty($r['extension_mode']) ? $r['extension_mode'] : 'from_now';
  $vdur     = isset($r['extension_duration_days']) ? $r['extension_duration_days'] : 365;
  $vrstatus = !empty($r['resulting_status']) ? $r['resulting_status'] : StatusEnum::Active;
  $vtc      = !empty($r['require_tandc']);
  $vtcid    = isset($r['co_terms_and_conditions_id']) ? $r['co_terms_and_conditions_id'] : '';
  $vsuccess = isset($r['success_message']) ? $r['success_message'] : '';
  $vinelig  = isset($r['ineligible_message']) ? $r['ineligible_message'] : '';
  $vnotify  = !empty($r['notify_on_renewal']);
  $vtmpl    = isset($r['co_message_template_id']) ? $r['co_message_template_id'] : '';

  $titleTxt = $vname !== '' ? $vname : _txt('pl.selfservicerenewal.fd.new_rule');

  echo '<div class="ssr-rule-card" data-rule-idx="' . h($idx) . '">';
  echo   '<div class="ssr-rule-header">';
  echo     '<h4 class="ssr-rule-title">' . h($titleTxt) . '</h4>';
  if ($e) {
    echo   '<button type="button" class="btn btn-sm btn-danger ssr-remove-rule">'
         . h(_txt('op.delete')) . '</button>';
  }
  echo   '</div>';

  // Hidden per-card state
  echo '<input type="hidden" name="' . $p . '[id]" value="' . h($vid) . '">';
  echo '<input type="hidden" name="' . $p . '[co_dashboard_widget_id]" value="' . h($widgetId) . '">';
  echo '<input type="hidden" name="' . $p . '[_delete]" value="0" class="ssr-delete-flag">';

  echo '<ul class="fields form-list form-list-admin">';

  // Name
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.name')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.name.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<input type="text" class="ssr-rule-name-input" maxlength="128"'
       . ' name="' . $p . '[name]" value="' . h($vname) . '"'
       . (!$e ? ' disabled' : '') . '>';
  echo '</div></li>';

  // Scope
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.scope_type'))
       . '</label> <span class="required">*</span></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.scope_type.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<select class="ssr-scope-type" name="' . $p . '[scope_type]"' . (!$e ? ' disabled' : '') . '>';
  foreach ($scopeOpts as $v => $lbl) {
    $sel = $vscope === $v ? ' selected' : '';
    echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
  }
  echo   '</select>';
  echo '</div></li>';

  // COU (conditionally shown)
  echo '<li class="ssr-scope-cou"' . ($vscope !== 'cou' ? ' style="display:none"' : '') . '>';
  echo   '<div class="field-name">';
  echo     '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.cou_id')) . '</label></div>';
  echo     '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.cou_id.desc')) . '</div>';
  echo   '</div><div class="field-info">';
  echo     '<select name="' . $p . '[cou_id]"' . (!$e ? ' disabled' : '') . '>';
  echo       '<option value="">&nbsp;</option>';
  foreach ($vv_cous as $v => $lbl) {
    $sel = (string)$vcou === (string)$v ? ' selected' : '';
    echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
  }
  echo     '</select>';
  echo   '</div></li>';

  // Affiliation
  echo '<li class="ssr-scope-affiliation"' . ($vscope !== 'affiliation' ? ' style="display:none"' : '') . '>';
  echo   '<div class="field-name">';
  echo     '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.affiliation')) . '</label></div>';
  echo     '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.affiliation.desc')) . '</div>';
  echo   '</div><div class="field-info">';
  if (!empty($vv_affiliations)) {
    echo   '<select name="' . $p . '[affiliation]"' . (!$e ? ' disabled' : '') . '>';
    echo     '<option value="">&nbsp;</option>';
    foreach ($vv_affiliations as $v => $lbl) {
      $sel = (string)$vaffil === (string)$v ? ' selected' : '';
      echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
    }
    echo   '</select>';
  } else {
    echo   '<input type="text" name="' . $p . '[affiliation]" value="' . h($vaffil) . '"'
         . (!$e ? ' disabled' : '') . '>';
  }
  echo   '</div></li>';

  // Renewable statuses (checkbox list)
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.renewable_statuses'))
       . '</label> <span class="required">*</span></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.renewable_statuses.desc')) . '</div>';
  echo '</div><div class="field-info">';
  foreach ($vv_statuses as $v => $lbl) {
    $chk = in_array($v, $vstat, true) ? ' checked' : '';
    echo '<label class="checkbox-inline">';
    echo   '<input type="checkbox" name="' . $p . '[renewable_statuses_cb][]"'
         . ' value="' . h($v) . '"' . $chk . (!$e ? ' disabled' : '') . '> ' . h($lbl);
    echo '</label> ';
  }
  echo '</div></li>';

  // Renewal window days
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.renewal_window_days')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.renewal_window_days.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<input type="text" name="' . $p . '[renewal_window_days]" value="' . h($vwindow) . '"'
       . (!$e ? ' disabled' : '') . '>';
  echo '</div></li>';

  // Extension mode
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.extension_mode'))
       . '</label> <span class="required">*</span></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.extension_mode.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<select name="' . $p . '[extension_mode]"' . (!$e ? ' disabled' : '') . '>';
  foreach ($modeOpts as $v => $lbl) {
    $sel = $vmode === $v ? ' selected' : '';
    echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
  }
  echo   '</select>';
  echo '</div></li>';

  // Extension duration
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.extension_duration_days'))
       . '</label> <span class="required">*</span></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.extension_duration_days.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<input type="text" name="' . $p . '[extension_duration_days]" value="' . h($vdur) . '"'
       . (!$e ? ' disabled' : '') . '>';
  echo '</div></li>';

  // Resulting status
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.resulting_status'))
       . '</label> <span class="required">*</span></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.resulting_status.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<select name="' . $p . '[resulting_status]"' . (!$e ? ' disabled' : '') . '>';
  foreach ($resultStatusOpts as $v => $lbl) {
    $sel = (string)$vrstatus === (string)$v ? ' selected' : '';
    echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
  }
  echo   '</select>';
  echo '</div></li>';

  // Require T&C
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.require_tandc')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.require_tandc.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<input type="hidden" name="' . $p . '[require_tandc]" value="0">';
  echo   '<input type="checkbox" class="ssr-require-tandc" name="' . $p . '[require_tandc]" value="1"'
       . ($vtc ? ' checked' : '') . (!$e ? ' disabled' : '') . '>';
  echo '</div></li>';

  // T&C select (conditionally shown)
  echo '<li class="ssr-tandc-select"' . (!$vtc ? ' style="display:none"' : '') . '>';
  echo   '<div class="field-name">';
  echo     '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.tandc')) . '</label></div>';
  echo     '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.tandc.desc')) . '</div>';
  echo   '</div><div class="field-info">';
  echo     '<select name="' . $p . '[co_terms_and_conditions_id]"' . (!$e ? ' disabled' : '') . '>';
  echo       '<option value="">&nbsp;</option>';
  foreach ($vv_tandc_options as $v => $lbl) {
    $sel = (string)$vtcid === (string)$v ? ' selected' : '';
    echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
  }
  echo     '</select>';
  echo   '</div></li>';

  // Success message
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.success_message')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.success_message.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<textarea rows="3" name="' . $p . '[success_message]"' . (!$e ? ' disabled' : '') . '>'
       . h($vsuccess) . '</textarea>';
  echo '</div></li>';

  // Ineligible message
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.ineligible_message')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.ineligible_message.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<textarea rows="3" name="' . $p . '[ineligible_message]"' . (!$e ? ' disabled' : '') . '>'
       . h($vinelig) . '</textarea>';
  echo '</div></li>';

  // Notify
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.notify_on_renewal')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.notify_on_renewal.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<input type="hidden" name="' . $p . '[notify_on_renewal]" value="0">';
  echo   '<input type="checkbox" name="' . $p . '[notify_on_renewal]" value="1"'
       . ($vnotify ? ' checked' : '') . (!$e ? ' disabled' : '') . '>';
  echo '</div></li>';

  // Message template
  echo '<li><div class="field-name">';
  echo   '<div class="field-title"><label>' . h(_txt('pl.selfservicerenewal.fd.message_template')) . '</label></div>';
  echo   '<div class="field-desc">' . h(_txt('pl.selfservicerenewal.fd.message_template.desc')) . '</div>';
  echo '</div><div class="field-info">';
  echo   '<select name="' . $p . '[co_message_template_id]"' . (!$e ? ' disabled' : '') . '>';
  echo     '<option value="">&nbsp;</option>';
  foreach ($vv_message_templates as $v => $lbl) {
    $sel = (string)$vtmpl === (string)$v ? ' selected' : '';
    echo '<option value="' . h($v) . '"' . $sel . '>' . h($lbl) . '</option>';
  }
  echo   '</select>';
  echo '</div></li>';

  echo '</ul>';
  echo '</div>';
}
?>

<?php
/**
 * Render one table row summarizing a rule. The row exposes Edit/Delete
 * buttons; scope/name cells are kept in sync with the card's fields via JS.
 */
function ssrRenderRuleRow($idx, $r, $e, $scopeOpts, $vv_cous, $vv_affiliations) {
  $name = !empty($r['name']) ? $r['name'] : _txt('pl.selfservicerenewal.fd.new_rule');
  $scopeType = !empty($r['scope_type']) ? $r['scope_type'] : 'co';
  $scopeLbl  = isset($scopeOpts[$scopeType]) ? $scopeOpts[$scopeType] : $scopeType;

  $scopeDetail = '';
  if ($scopeType === 'cou' && !empty($r['cou_id'])
      && isset($vv_cous[$r['cou_id']])) {
    $scopeDetail = ' (' . $vv_cous[$r['cou_id']] . ')';
  } elseif ($scopeType === 'affiliation' && !empty($r['affiliation'])) {
    $aff = $r['affiliation'];
    if (isset($vv_affiliations[$aff])) $aff = $vv_affiliations[$aff];
    $scopeDetail = ' (' . $aff . ')';
  }

  echo '<tr class="ssr-rule-row" data-rule-idx="' . h($idx) . '">';
  echo   '<td class="ssr-row-name">' . h($name) . '</td>';
  echo   '<td class="ssr-row-scope">' . h($scopeLbl . $scopeDetail) . '</td>';
  echo   '<td class="ssr-row-actions" style="white-space:nowrap;">';
  echo     '<button type="button" class="btn btn-sm btn-default ssr-row-edit">'
         . h(_txt('op.edit')) . '</button> ';
  if ($e) {
    echo   '<button type="button" class="btn btn-sm btn-danger ssr-row-delete">'
         . h(_txt('op.delete')) . '</button>';
  }
  echo   '</td>';
  echo '</tr>';
}
?>

<div class="co-info-topbox">
  <?php print _txt('pl.selfservicerenewal.warn.scope'); ?>
</div>

<table class="ssr-rules-table" id="ssr-rules-table">
  <thead>
    <tr>
      <th><?php print _txt('pl.selfservicerenewal.fd.name'); ?></th>
      <th><?php print _txt('pl.selfservicerenewal.fd.scope_type'); ?></th>
      <th><?php print _txt('op.action'); ?></th>
    </tr>
  </thead>
  <tbody id="ssr-rules-tbody">
    <?php foreach ($rules as $i => $rule): ?>
      <?php ssrRenderRuleRow($i, $rule['CoSelfServiceRenewalPlugin'], $e,
                             $scopeOpts, $vv_cous, $vv_affiliations); ?>
    <?php endforeach; ?>
  </tbody>
</table>

<?php if ($e): ?>
  <p class="ssr-add-row">
    <button type="button" id="ssr-add-rule-btn" class="btn btn-primary">
      + <?php print _txt('pl.selfservicerenewal.fd.add_rule'); ?>
    </button>
  </p>
<?php endif; ?>

<div id="ssr-detail-panel">
  <?php foreach ($rules as $i => $rule): ?>
    <?php ssrRenderRuleCard(
      $i,
      $rule['CoSelfServiceRenewalPlugin'],
      $e,
      $widgetId,
      $scopeOpts,
      $modeOpts,
      $resultStatusOpts,
      $vv_statuses,
      $vv_cous,
      $vv_affiliations,
      $vv_tandc_options,
      $vv_message_templates
    ); ?>
  <?php endforeach; ?>
</div>

<?php if ($e): ?>
  <template id="ssr-rule-template">
    <?php ssrRenderRuleCard('__IDX__', array(), $e, $widgetId,
      $scopeOpts, $modeOpts, $resultStatusOpts,
      $vv_statuses, $vv_cous, $vv_affiliations,
      $vv_tandc_options, $vv_message_templates); ?>
  </template>
  <template id="ssr-row-template">
    <?php ssrRenderRuleRow('__IDX__', array(), $e,
      $scopeOpts, $vv_cous, $vv_affiliations); ?>
  </template>

  <div class="ssr-submit-row">
    <?php print $this->Form->submit($submit_label); ?>
  </div>
<?php endif; ?>

<script type="text/javascript">
(function(){
  var tbody    = document.getElementById('ssr-rules-tbody');
  var panel    = document.getElementById('ssr-detail-panel');
  var tplRow   = document.getElementById('ssr-row-template');
  var tplCard  = document.getElementById('ssr-rule-template');
  var addBtn   = document.getElementById('ssr-add-rule-btn');

  function rowForIdx(idx)  { return tbody.querySelector('.ssr-rule-row[data-rule-idx="'+idx+'"]'); }
  function cardForIdx(idx) { return panel.querySelector('.ssr-rule-card[data-rule-idx="'+idx+'"]'); }

  function nextIndex() {
    var max = -1;
    panel.querySelectorAll('.ssr-rule-card').forEach(function(c){
      var idx = parseInt(c.getAttribute('data-rule-idx'), 10);
      if (!isNaN(idx) && idx > max) max = idx;
    });
    return max + 1;
  }

  function selectRule(idx) {
    tbody.querySelectorAll('.ssr-rule-row').forEach(function(r){
      r.classList.toggle('ssr-row-active', r.getAttribute('data-rule-idx') === String(idx));
    });
    panel.querySelectorAll('.ssr-rule-card').forEach(function(c){
      c.style.display = (c.getAttribute('data-rule-idx') === String(idx)) ? '' : 'none';
    });
  }

  function applyVisibility(card) {
    var scope = card.querySelector('.ssr-scope-type');
    var couLi = card.querySelector('.ssr-scope-cou');
    var affLi = card.querySelector('.ssr-scope-affiliation');
    if (scope && couLi) couLi.style.display = (scope.value === 'cou') ? '' : 'none';
    if (scope && affLi) affLi.style.display = (scope.value === 'affiliation') ? '' : 'none';

    var req  = card.querySelector('.ssr-require-tandc');
    var tcLi = card.querySelector('.ssr-tandc-select');
    if (req && tcLi) tcLi.style.display = req.checked ? '' : 'none';
  }

  function scopeLabelFor(card) {
    var scopeSel = card.querySelector('.ssr-scope-type');
    if (!scopeSel) return '';
    var label = scopeSel.options[scopeSel.selectedIndex].text;

    if (scopeSel.value === 'cou') {
      var cou = card.querySelector('select[name$="[cou_id]"]');
      if (cou && cou.value) {
        label += ' (' + cou.options[cou.selectedIndex].text + ')';
      }
    } else if (scopeSel.value === 'affiliation') {
      var aff = card.querySelector('[name$="[affiliation]"]');
      if (aff && aff.value) {
        var txt = aff.tagName === 'SELECT' ? aff.options[aff.selectedIndex].text : aff.value;
        label += ' (' + txt + ')';
      }
    }
    return label;
  }

  function syncRow(card) {
    var idx = card.getAttribute('data-rule-idx');
    var row = rowForIdx(idx);
    if (!row) return;

    var nameInput = card.querySelector('.ssr-rule-name-input');
    var nameCell  = row.querySelector('.ssr-row-name');
    if (nameInput && nameCell) {
      nameCell.textContent = nameInput.value || 'New rule';
    }
    var scopeCell = row.querySelector('.ssr-row-scope');
    if (scopeCell) {
      scopeCell.textContent = scopeLabelFor(card);
    }

    var title = card.querySelector('.ssr-rule-title');
    if (nameInput && title) title.textContent = nameInput.value || 'New rule';
  }

  function bindCard(card) {
    var scope = card.querySelector('.ssr-scope-type');
    if (scope) scope.addEventListener('change', function(){
      applyVisibility(card); syncRow(card);
    });
    var req = card.querySelector('.ssr-require-tandc');
    if (req) req.addEventListener('change', function(){ applyVisibility(card); });

    var nameInput = card.querySelector('.ssr-rule-name-input');
    if (nameInput) nameInput.addEventListener('input', function(){ syncRow(card); });

    card.querySelectorAll('select[name$="[cou_id]"], [name$="[affiliation]"]').forEach(function(el){
      el.addEventListener('change', function(){ syncRow(card); });
      el.addEventListener('input',  function(){ syncRow(card); });
    });
  }

  function bindRow(row) {
    var idx = row.getAttribute('data-rule-idx');
    var editBtn   = row.querySelector('.ssr-row-edit');
    var deleteBtn = row.querySelector('.ssr-row-delete');

    if (editBtn) editBtn.addEventListener('click', function(){ selectRule(idx); });

    if (deleteBtn) deleteBtn.addEventListener('click', function(){
      if (!confirm('Remove this rule?')) return;
      var card = cardForIdx(idx);
      if (card) {
        var flag = card.querySelector('.ssr-delete-flag');
        if (flag) flag.value = '1';
        card.style.display = 'none';
      }
      row.remove();

      var firstRow = tbody.querySelector('.ssr-rule-row');
      if (firstRow) selectRule(firstRow.getAttribute('data-rule-idx'));
    });
  }

  if (addBtn && tplRow && tplCard) {
    addBtn.addEventListener('click', function(){
      var idx = nextIndex();

      var rowClone = document.importNode(tplRow.content, true);
      rowClone.querySelectorAll('[data-rule-idx="__IDX__"]').forEach(function(el){
        el.setAttribute('data-rule-idx', idx);
      });
      tbody.appendChild(rowClone);
      var newRow = tbody.lastElementChild;

      var cardClone = document.importNode(tplCard.content, true);
      cardClone.querySelectorAll('[name]').forEach(function(el){
        el.setAttribute('name', el.getAttribute('name').replace(/__IDX__/g, idx));
      });
      cardClone.querySelectorAll('[data-rule-idx="__IDX__"]').forEach(function(el){
        el.setAttribute('data-rule-idx', idx);
      });
      panel.appendChild(cardClone);
      var newCard = panel.lastElementChild;

      bindRow(newRow);
      bindCard(newCard);
      applyVisibility(newCard);
      syncRow(newCard);
      selectRule(idx);

      var nameInput = newCard.querySelector('.ssr-rule-name-input');
      if (nameInput) nameInput.focus();
    });
  }

  // Initial binding / state
  panel.querySelectorAll('.ssr-rule-card').forEach(function(card){
    bindCard(card);
    applyVisibility(card);
  });
  tbody.querySelectorAll('.ssr-rule-row').forEach(bindRow);

  var firstRow = tbody.querySelector('.ssr-rule-row');
  if (firstRow) selectRule(firstRow.getAttribute('data-rule-idx'));
})();
</script>

<style>
  .ssr-rules-table {
    width: 100%; border-collapse: collapse; margin-bottom: 1em;
  }
  .ssr-rules-table th,
  .ssr-rules-table td {
    padding: 6px 10px; border-bottom: 1px solid #ddd; vertical-align: middle;
  }
  .ssr-rules-table th { background: #f5f5f5; text-align: left; }
  .ssr-rule-row.ssr-row-active { background: #eef4ff; font-weight: bold; }

  .ssr-rule-card {
    border: 1px solid #ccc; border-radius: 4px;
    padding: 1em; margin-bottom: 1em; background: #fafafa;
  }
  .ssr-rule-header {
    display: flex; justify-content: space-between;
    align-items: center; margin-bottom: 0.5em;
  }
  .ssr-rule-title { margin: 0; }
  .ssr-add-row, .ssr-submit-row { margin-top: 1em; }
</style>
