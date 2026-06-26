<?php
/**
 * COmanage Registry Co Self-Service Renewal Plugins Controller
 *
 * Handles both the admin configuration interface (edit/view) and the
 * user-facing renewal actions (display, renew).
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

App::uses('SDWController', 'Controller');

class CoSelfServiceRenewalPluginsController extends SDWController {

  // Cake class name
  public $name = "CoSelfServiceRenewalPlugins";

  public $uses = array(
    'SelfServiceRenewalPlugin.CoSelfServiceRenewalPlugin',
    'CoTermsAndConditions',
    'CoMessageTemplate',
    'Cou',
  );

  // -------------------------------------------------------------------------
  // Callbacks
  // -------------------------------------------------------------------------

  /**
   * Callback before filters run. Exempt the admin edit action from
   * SecurityComponent form-tamper validation: the edit form includes
   * raw-HTML checkbox inputs (kept in sync with a hidden field via JS)
   * that FormHelper does not track, which otherwise causes a black-hole.
   * Edit is already admin-only via isAuthorized(), so this is safe.
   *
   * @since  COmanage Registry v4.1.0
   */
  public function beforeFilter() {
    $this->Security->unlockedActions = array('edit', 'renew');
    parent::beforeFilter();
  }

  /**
   * Handle both GET (render form) and POST (batch save) for the admin edit
   * page. Every rule attached to the widget is managed inline from this one
   * page; on submit, we iterate data[CoSelfServiceRenewalPlugin][rules][] and
   * insert/update/delete as needed in a single transaction.
   *
   * @since  COmanage Registry v4.1.0
   * @param  integer $id  The anchor CoSelfServiceRenewalPlugin.id from the URL
   */
  public function edit($id = null) {
    $anchor = $this->CoSelfServiceRenewalPlugin->getConfig();
    if (empty($anchor)) {
      $this->Flash->set(_txt('pl.selfservicerenewal.er.config'), array('key' => 'error'));
      $this->_redirectToDashboard();
      return;
    }

    $widgetId = (int)$anchor['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'];
    $desc     = isset($anchor['CoDashboardWidget']['description'])
                ? $anchor['CoDashboardWidget']['description']
                : '';

    $this->set('title_for_layout', _txt('op.edit-a', array($desc)));
    $this->set('submit_label',     _txt('op.save'));
    $this->set('co_self_service_renewal_plugins', array(0 => $anchor));

    if ($this->request->is('post') || $this->request->is('put')) {
      if ($this->_saveRules($widgetId)) {
        $this->Flash->set(_txt('rs.saved'), array('key' => 'success'));
        $this->redirect(array('action' => 'edit', $id));
        return;
      }
      // On failure we fall through and re-render the form with the posted
      // data preserved by CakePHP.
    }
  }

  /**
   * Persist the rules array posted from the edit form. Returns true on
   * success, false if any rule failed validation (in which case the caller
   * should re-render the form).
   *
   * @since  COmanage Registry v4.1.0
   * @param  integer $widgetId  CoDashboardWidget.id this widget is bound to
   * @return boolean
   */
  protected function _saveRules($widgetId) {
    $incoming = array();
    if (!empty($this->request->data['CoSelfServiceRenewalPlugin']['rules'])) {
      $incoming = $this->request->data['CoSelfServiceRenewalPlugin']['rules'];
    }

    $db = $this->CoSelfServiceRenewalPlugin->getDataSource();
    $db->begin();

    try {
      $survivors = 0;

      foreach ($incoming as $rule) {
        $rid      = !empty($rule['id']) ? (int)$rule['id'] : 0;
        $toDelete = !empty($rule['_delete']);

        if ($toDelete) {
          if ($rid) {
            $this->CoSelfServiceRenewalPlugin->delete($rid);
          }
          continue;
        }

        // Skip entirely blank newly-added rows (user clicked +Add then
        // didn't fill anything in).
        $ruleName = isset($rule['name']) ? trim($rule['name']) : '';
        if (!$rid && $ruleName === '') {
          continue;
        }

        // Fold the checkbox group into the CSV column the model expects.
        if (isset($rule['renewable_statuses_cb']) && is_array($rule['renewable_statuses_cb'])) {
          $rule['renewable_statuses'] = implode(',',
            array_filter($rule['renewable_statuses_cb'], 'strlen'));
        }
        unset($rule['renewable_statuses_cb'], $rule['_delete']);

        $rule['co_dashboard_widget_id'] = $widgetId;

        $this->CoSelfServiceRenewalPlugin->create();
        if ($rid) {
          $this->CoSelfServiceRenewalPlugin->id = $rid;
        }

        if (!$this->CoSelfServiceRenewalPlugin->save(array('CoSelfServiceRenewalPlugin' => $rule))) {
          $db->rollback();
          $label = $ruleName !== '' ? $ruleName : ('#' . ($rid ?: 'new'));
          $errs  = array_keys($this->CoSelfServiceRenewalPlugin->validationErrors);
          $this->Flash->set(
            'Rule "' . $label . '" failed validation: ' . implode(', ', $errs),
            array('key' => 'error')
          );
          return false;
        }

        $survivors++;
      }

      if ($survivors === 0) {
        $db->rollback();
        $this->Flash->set(_txt('pl.selfservicerenewal.er.no_rules'), array('key' => 'error'));
        return false;
      }

      $db->commit();
      return true;
    }
    catch (Exception $e) {
      $db->rollback();
      $this->Flash->set($e->getMessage(), array('key' => 'error'));
      return false;
    }
  }

  /**
   * Callback before views are rendered.
   * Passes common view variables used by both the admin config form and the
   * display view.
   *
   * @since  COmanage Registry v4.1.0
   */
  public function beforeRender() {
    // Pass available StatusEnum values so the admin can pick renewable statuses
    // and the resulting status.
    $statuses = array(
      StatusEnum::Active              => _txt('en.status', null, StatusEnum::Active),
      StatusEnum::Approved            => _txt('en.status', null, StatusEnum::Approved),
      StatusEnum::Confirmed           => _txt('en.status', null, StatusEnum::Confirmed),
      StatusEnum::Expired             => _txt('en.status', null, StatusEnum::Expired),
      StatusEnum::GracePeriod         => _txt('en.status', null, StatusEnum::GracePeriod),
      StatusEnum::Pending             => _txt('en.status', null, StatusEnum::Pending),
      StatusEnum::Suspended           => _txt('en.status', null, StatusEnum::Suspended),
    );
    $this->set('vv_statuses', $statuses);

    // Pass active T&C options for the T&C selector
    $args = array();
    $args['conditions']['CoTermsAndConditions.co_id']  = $this->cur_co['Co']['id'];
    $args['conditions']['CoTermsAndConditions.status'] = SuspendableStatusEnum::Active;
    $args['fields']  = array('CoTermsAndConditions.id', 'CoTermsAndConditions.description');
    $args['contain'] = false;
    $this->set('vv_tandc_options', $this->CoTermsAndConditions->find('list', $args));

    // Pass active COUs for scope selection
    $args = array();
    $args['conditions']['Cou.co_id']  = $this->cur_co['Co']['id'];
    $args['conditions'][] = 'Cou.deleted IS NOT TRUE';
    $args['fields']  = array('Cou.id', 'Cou.name');
    $args['contain'] = false;
    $this->set('vv_cous', $this->Cou->find('list', $args));

    // Pass affiliation options (via CoPersonRole->types which reads extended type config)
    $CoPersonRole = ClassRegistry::init('CoPersonRole');
    $this->set('vv_affiliations',
               $CoPersonRole->types($this->cur_co['Co']['id'], 'affiliation'));

    // Pass active message templates for notification
    $args = array();
    $args['conditions']['CoMessageTemplate.co_id']  = $this->cur_co['Co']['id'];
    $args['conditions']['CoMessageTemplate.status'] = SuspendableStatusEnum::Active;
    $args['fields']  = array('CoMessageTemplate.id', 'CoMessageTemplate.description');
    $args['contain'] = false;
    $this->set('vv_message_templates', $this->CoMessageTemplate->find('list', $args));

    // Anchor config (framework's default row). Used for display and for
    // breadcrumbs on the edit page.
    $cfg = $this->CoSelfServiceRenewalPlugin->getConfig();
    $this->set('vv_config', $cfg);

    $widgetId = !empty($cfg['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'])
                ? (int)$cfg['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id']
                : null;

    // On edit, load every rule attached to the same widget so the admin can
    // manage them all inline from one screen.
    $rules = array();
    if (!empty($widgetId)) {
      $rules = $this->CoSelfServiceRenewalPlugin->getConfigsForWidget($widgetId);
    }
    $this->set('vv_rules', $rules);
    $this->set('vv_dwid',  $widgetId);

    parent::beforeRender();
  }

  // -------------------------------------------------------------------------
  // Widget display (user-facing)
  // -------------------------------------------------------------------------

  /**
   * Render the renewal widget for the currently logged-in CO Person.
   *
   * @since  COmanage Registry v4.1.0
   * @param  integer $id  CoSelfServiceRenewalPlugin.id
   */
  public function display($id) {
    $anchor = $this->CoSelfServiceRenewalPlugin->getConfig();

    if (empty($anchor)) {
      $this->set('vv_roles', array());
      $this->set('vv_widget_id', $id);
      return;
    }

    // Load every rule attached to this widget and evaluate the user's roles
    // against each. A role may match more than one rule; we dedupe per role,
    // preferring the first rule that declares it eligible.
    $widgetId = $anchor['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'];
    $configs  = $this->CoSelfServiceRenewalPlugin->getConfigsForWidget($widgetId);

    $byRole = array();  // role_id => row with ssr_config attached
    foreach ($configs as $cfg) {
      $matches = $this->CoSelfServiceRenewalPlugin->eligibleRolesForPerson(
        $cfg,
        $this->reqCoPersonId
      );
      foreach ($matches as $row) {
        $rid = $row['CoPersonRole']['id'];
        if (isset($byRole[$rid])) {
          // Already shown under an earlier rule; only replace if the current
          // row became eligible and the stored one is not.
          if (!empty($row['ssr_eligibility']['eligible'])
              && empty($byRole[$rid]['ssr_eligibility']['eligible'])) {
            $row['ssr_config'] = $cfg['CoSelfServiceRenewalPlugin'];
            $byRole[$rid] = $row;
          }
        } else {
          $row['ssr_config'] = $cfg['CoSelfServiceRenewalPlugin'];
          $byRole[$rid] = $row;
        }
      }
    }

    $this->set('vv_roles',     array_values($byRole));
    $this->set('vv_widget_id', $id);
  }

  // -------------------------------------------------------------------------
  // Renewal action
  // -------------------------------------------------------------------------

  /**
   * Handle a renewal request for a specific role.
   *
   * Flow:
   *  POST  role_id=N           → check eligibility
   *    if T&C required         → render review_tc.ctp
   *  POST  role_id=N &
   *        tc_confirmed=1      → record T&C agreement + renew
   *
   * All eligibility and ownership checks are enforced server-side regardless
   * of what is shown in the UI.
   *
   * @since  COmanage Registry v4.1.0
   * @param  integer $id  CoSelfServiceRenewalPlugin.id
   */
  public function renew($id) {
    if (!$this->request->is('post')) {
      $this->redirect(array('action' => 'display', $id));
      return;
    }

    $anchor = $this->CoSelfServiceRenewalPlugin->getConfig();

    if (empty($anchor)) {
      $this->Flash->set(_txt('pl.selfservicerenewal.er.config'), array('key' => 'error'));
      $this->_redirectToDashboard();
      return;
    }

    // FormHelper nests fields under the model key (data[CoSelfServiceRenewalPlugin][role_id]),
    // but also accept the flat name for direct/legacy callers.
    $data = $this->request->data;
    $nested = isset($data['CoSelfServiceRenewalPlugin']) ? $data['CoSelfServiceRenewalPlugin'] : array();

    $roleId      = isset($nested['role_id']) ? (int)$nested['role_id']
                 : (isset($data['role_id']) ? (int)$data['role_id'] : 0);
    $configId    = isset($nested['config_id']) ? (int)$nested['config_id']
                 : (isset($data['config_id']) ? (int)$data['config_id'] : 0);
    $tcConfirmed = !empty($nested['tc_confirmed']) || !empty($data['tc_confirmed']);

    // Resolve the rule being renewed against. The form is expected to submit
    // a config_id naming which rule declared this role eligible; fall back to
    // the anchor config so existing single-rule deployments keep working.
    $widgetId = $anchor['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'];
    $cfg      = null;
    if ($configId) {
      $cfg = $this->CoSelfServiceRenewalPlugin->getConfigById($configId);
      // Reject config IDs that don't belong to this widget (anti-tamper).
      if (!empty($cfg)
          && (int)$cfg['CoSelfServiceRenewalPlugin']['co_dashboard_widget_id'] !== (int)$widgetId) {
        $cfg = null;
      }
    }
    if (empty($cfg)) {
      $cfg = $anchor;
    }

    if (!$roleId) {
      $this->Flash->set(_txt('pl.selfservicerenewal.er.invalid_role'), array('key' => 'error'));
      $this->_redirectToDashboard();
      return;
    }

    // Server-side eligibility check
    $eligibility = $this->CoSelfServiceRenewalPlugin->checkEligibility(
      $cfg,
      $this->reqCoPersonId,
      $roleId
    );

    if (!$eligibility['eligible']) {
      $this->Flash->set($eligibility['reason_text'], array('key' => 'error'));
      $this->_redirectToDashboard();
      return;
    }

    // If T&C is required and not yet confirmed, show the review page
    if ($eligibility['require_tandc'] && !$tcConfirmed) {
      // Load T&C content for display
      $tandcRecord = null;
      if ($eligibility['tandc_id']) {
        $args = array();
        $args['conditions']['CoTermsAndConditions.id']      = $eligibility['tandc_id'];
        $args['conditions'][] = 'CoTermsAndConditions.deleted IS NOT TRUE';
        $args['contain'] = false;
        $tandcRecord = $this->CoTermsAndConditions->find('first', $args);
      }

      $this->set('vv_eligibility',  $eligibility);
      $this->set('vv_tandc',        $tandcRecord);
      $this->set('vv_role_id',      $roleId);
      $this->set('vv_config_id',    (int)$cfg['CoSelfServiceRenewalPlugin']['id']);
      $this->set('vv_widget_id',    $id);
      $this->render('review_tc');
      return;
    }

    // Perform the renewal
    try {
      $identifier = $this->Session->read('Auth.User.username');
      if (empty($identifier)) {
        $identifier = 'co_person_id:' . $this->reqCoPersonId;
      }

      $newValidThrough = $this->CoSelfServiceRenewalPlugin->renewRole(
        $cfg,
        $this->reqCoPersonId,
        $roleId,
        $tcConfirmed,
        $identifier
      );

      $successMsg = !empty($cfg['CoSelfServiceRenewalPlugin']['success_message'])
                    ? $cfg['CoSelfServiceRenewalPlugin']['success_message']
                    : _txt('pl.selfservicerenewal.rs.success', array($newValidThrough));

      $this->Flash->set($successMsg, array('key' => 'success'));
    }
    catch (Exception $e) {
      $this->Flash->set($e->getMessage(), array('key' => 'error'));
    }

    $this->_redirectToDashboard();
  }

  // -------------------------------------------------------------------------
  // Authorization
  // -------------------------------------------------------------------------

  /**
   * Authorization for this Controller, called by Auth component.
   * - precondition: Session.Auth holds data used for authz decisions
   * - postcondition: $permissions set with calculated permissions
   *
   * @since  COmanage Registry v4.1.0
   * @return array  Permissions
   */
  public function isAuthorized() {
    $roles = $this->Role->calculateCMRoles();

    // calculateParentPermissions checks dashboard visibility for non-admins
    $p = $this->calculateParentPermissions($roles);

    // Only CO/CM admins may delete the widget configuration
    $p['delete'] = ($roles['cmadmin'] || $roles['coadmin']);

    // Only CO/CM admins may edit widget configuration
    $p['edit'] = ($roles['cmadmin'] || $roles['coadmin']);

    // Only CO/CM admins may view the raw configuration
    $p['view'] = ($roles['cmadmin'] || $roles['coadmin']);

    // Any CO member (or admin) may attempt a renewal via the widget
    $p['renew'] = ($roles['cmadmin'] || $roles['coadmin'] || $roles['comember']);

    $this->set('permissions', $p);
    return isset($p[$this->action]) ? $p[$this->action] : false;
  }

  // -------------------------------------------------------------------------
  // Private helpers
  // -------------------------------------------------------------------------

  /**
   * Redirect the user back to their CO Dashboard after a renewal attempt.
   *
   * @since  COmanage Registry v4.1.0
   */
  protected function _redirectToDashboard() {
    $this->redirect(array(
      'plugin'     => null,
      'controller' => 'co_dashboards',
      'action'     => 'dashboard',
      'co'         => $this->cur_co['Co']['id'],
    ));
  }
}
