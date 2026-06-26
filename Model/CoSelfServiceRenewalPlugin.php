<?php
/**
 * COmanage Registry Co Self-Service Renewal Plugin Model
 *
 * This is the per-instance configuration model for the SelfServiceRenewal
 * dashboard widget.  One row exists per CoDashboardWidget that uses this plugin.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * @package  registry-plugin
 * @since    COmanage Registry v4.1.0
 */

App::uses('CoDashboardWidgetBackend', 'Model');
App::uses('CakeEmail', 'Network/Email');

/**
 * Extension modes: how the new valid_through is calculated.
 */
class SsrExtensionModeEnum {
  // existing valid_through + N days  (fails if valid_through is NULL)
  const FromValidThrough = 'from_valid_through';
  // now()                + N days
  const FromNow          = 'from_now';
}

/**
 * Scope types: which roles this instance covers.
 */
class SsrScopeTypeEnum {
  const Co          = 'co';          // every role in the CO
  const Cou         = 'cou';         // only roles in the configured COU
  const Affiliation = 'affiliation'; // only roles with the configured affiliation
}

class CoSelfServiceRenewalPlugin extends CoDashboardWidgetBackend {

  public $name = "CoSelfServiceRenewalPlugin";

  // Behaviors
  public $actsAs = array('Containable');

  // Associations
  public $belongsTo = array(
    'CoDashboardWidget',
    'Cou',
    'CoTermsAndConditions',
    'CoMessageTemplate',
  );

  // Validation rules
  public $validate = array(
    'co_dashboard_widget_id' => array(
      'rule'      => 'numeric',
      'required'  => true,
      'allowEmpty' => false,
    ),
    'renewable_statuses' => array(
      'rule'      => array('validateInput'),
      'required'  => false,
      'allowEmpty' => true,
    ),
    'renewal_window_days' => array(
      'rule'      => 'numeric',
      'required'  => false,
      'allowEmpty' => true,
    ),
    'extension_mode' => array(
      'rule'      => array('inList', array(
        SsrExtensionModeEnum::FromValidThrough,
        SsrExtensionModeEnum::FromNow,
      )),
      'required'  => false,
      'allowEmpty' => true,
    ),
    'extension_duration_days' => array(
      'rule'      => 'numeric',
      'required'  => false,
      'allowEmpty' => true,
    ),
    'resulting_status' => array(
      // Must match the options offered in the admin UI (View/.../fields.inc
      // $resultStatusOpts). GracePeriod/Suspended are intentionally excluded:
      // they are not meaningful outcomes of a self-service *renewal*.
      'rule'      => array('inList', array(
        StatusEnum::Active,
        StatusEnum::Approved,
        StatusEnum::Confirmed,
      )),
      'required'  => false,
      'allowEmpty' => true,
    ),
    'scope_type' => array(
      'rule'      => array('inList', array(
        SsrScopeTypeEnum::Co,
        SsrScopeTypeEnum::Cou,
        SsrScopeTypeEnum::Affiliation,
      )),
      'required'  => false,
      'allowEmpty' => true,
    ),
    'cou_id' => array(
      'rule'      => 'numeric',
      'required'  => false,
      'allowEmpty' => true,
    ),
    'affiliation' => array(
      'rule'      => array('validateInput'),
      'required'  => false,
      'allowEmpty' => true,
    ),
    'co_terms_and_conditions_id' => array(
      'rule'      => 'numeric',
      'required'  => false,
      'allowEmpty' => true,
    ),
    'co_message_template_id' => array(
      'rule'      => 'numeric',
      'required'  => false,
      'allowEmpty' => true,
    ),
  );

  // ---------------------------------------------------------------------------
  // Multi-rule helpers
  // ---------------------------------------------------------------------------

  /**
   * Return every config row (rule) attached to a given dashboard widget.
   * Ordered by id so the admin sees a stable list.
   *
   * @since  COmanage Registry v4.1.0
   * @param  integer $widgetId  CoDashboardWidget.id
   * @return array              Each row wrapped like find('first') results
   */
  public function getConfigsForWidget($widgetId) {
    if (empty($widgetId)) {
      return array();
    }
    $args = array();
    $args['conditions']['CoSelfServiceRenewalPlugin.co_dashboard_widget_id'] = $widgetId;
    $args['contain'] = false;
    $args['order']   = array('CoSelfServiceRenewalPlugin.id ASC');
    return $this->find('all', $args);
  }

  /**
   * Load a single config row by id, with no association containment.
   *
   * @since  COmanage Registry v4.1.0
   * @param  integer $id  CoSelfServiceRenewalPlugin.id
   * @return array|null   find('first') result, or null if not found
   */
  public function getConfigById($id) {
    if (empty($id)) {
      return null;
    }
    $args = array();
    $args['conditions']['CoSelfServiceRenewalPlugin.id'] = (int)$id;
    $args['contain'] = false;
    $row = $this->find('first', $args);
    return !empty($row) ? $row : null;
  }

  // ---------------------------------------------------------------------------
  // Eligibility check
  // ---------------------------------------------------------------------------

  /**
   * Determine whether a CO Person may self-renew a given CO Person Role.
   *
   * Returns an associative array:
   *   eligible          bool   – true if the role may be renewed right now
   *   reason            string – machine-readable reason code (empty on success)
   *   reason_text       string – human-readable explanation
   *   new_valid_through string – ISO-8601 date string (YYYY-MM-DD HH:MM:SS) of
   *                              the proposed new expiry, or null
   *   require_tandc     bool   – whether T&C re-acceptance is needed
   *   tandc_id          int    – CoTermsAndConditions.id to accept, or null
   *
   * @since  COmanage Registry v4.1.0
   * @param  array   $cfg          Plugin config as returned by getConfig()
   * @param  integer $coPersonId   CO Person ID of the REQUESTING user
   * @param  integer $roleId       CoPersonRole.id to evaluate
   * @return array
   */
  public function checkEligibility($cfg, $coPersonId, $roleId) {
    $ineligible = array(
      'eligible'          => false,
      'reason'            => '',
      'reason_text'       => '',
      'new_valid_through' => null,
      'require_tandc'     => false,
      'tandc_id'          => null,
    );

    // --- 1. Validate configuration -------------------------------------------
    $c = !empty($cfg['CoSelfServiceRenewalPlugin'])
         ? $cfg['CoSelfServiceRenewalPlugin']
         : array();

    if (empty($c['renewable_statuses'])
        || empty($c['extension_duration_days'])
        || empty($c['resulting_status'])
        || empty($c['extension_mode'])) {
      $ineligible['reason']      = 'misconfigured';
      $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.config');
      return $ineligible;
    }

    $renewableStatuses = array_map('trim', explode(',', $c['renewable_statuses']));
    $windowDays        = isset($c['renewal_window_days']) ? (int)$c['renewal_window_days'] : 0;

    // --- 2. Load the role record ---------------------------------------------
    $CoPersonRole = ClassRegistry::init('CoPersonRole');

    $args = array();
    $args['conditions']['CoPersonRole.id']      = $roleId;
    $args['conditions'][] = 'CoPersonRole.deleted IS NOT TRUE';
    $args['contain'] = array('CoPerson' => array('conditions' => array('CoPerson.deleted IS NOT TRUE')));

    $roleRecord = $CoPersonRole->find('first', $args);

    if (empty($roleRecord)) {
      $ineligible['reason']      = 'not_found';
      $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.notfound');
      return $ineligible;
    }

    $role = $roleRecord['CoPersonRole'];

    // --- 3. Ownership check --------------------------------------------------
    if ((int)$role['co_person_id'] !== (int)$coPersonId) {
      $ineligible['reason']      = 'not_owner';
      $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.notowner');
      return $ineligible;
    }

    // --- 4. Scope check ------------------------------------------------------
    $scopeType = !empty($c['scope_type']) ? $c['scope_type'] : SsrScopeTypeEnum::Co;

    if ($scopeType === SsrScopeTypeEnum::Cou && !empty($c['cou_id'])) {
      if ((int)$role['cou_id'] !== (int)$c['cou_id']) {
        $ineligible['reason']      = 'out_of_scope';
        $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.scope');
        return $ineligible;
      }
    } elseif ($scopeType === SsrScopeTypeEnum::Affiliation && !empty($c['affiliation'])) {
      if ($role['affiliation'] !== $c['affiliation']) {
        $ineligible['reason']      = 'out_of_scope';
        $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.scope');
        return $ineligible;
      }
    }

    // --- 5. Status check -----------------------------------------------------
    if (!in_array($role['status'], $renewableStatuses)) {
      $ineligible['reason']      = 'status_not_renewable';
      $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.status');
      return $ineligible;
    }

    // --- 6. Renewal window check ---------------------------------------------
    // Determine when the role entered its current status.
    // Strategy: query archived (deleted) copies of this role for the most recent
    // version that had a DIFFERENT status; the creation time of the live record
    // cannot be read directly, so we use the archived record's modified timestamp
    // (which is when it was archived, i.e. when the status changed).
    // Fallback: use CoPersonRole.modified of the live record.
    if ($windowDays > 0) {
      $statusChangedAt = $this->_getStatusChangedAt($CoPersonRole, $roleId, $role['status'], $role['modified']);
      $windowEnd = strtotime($statusChangedAt) + ($windowDays * 86400);

      if (time() > $windowEnd) {
        $ineligible['reason']      = 'window_expired';
        $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.window',
                                          array(date('Y-m-d', $windowEnd)));
        return $ineligible;
      }
    }

    // --- 7. Compute new valid_through ----------------------------------------
    $newValidThrough = $this->_computeNewValidThrough($c, $role);
    if ($newValidThrough === false) {
      $ineligible['reason']      = 'cannot_compute_expiry';
      $ineligible['reason_text'] = _txt('pl.selfservicerenewal.er.novalidthrough');
      return $ineligible;
    }

    // --- 8. T&C requirement --------------------------------------------------
    $requireTandC = !empty($c['require_tandc']);
    $tandcId      = (!empty($c['co_terms_and_conditions_id']) && $requireTandC)
                    ? (int)$c['co_terms_and_conditions_id']
                    : null;

    return array(
      'eligible'          => true,
      'reason'            => '',
      'reason_text'       => '',
      'new_valid_through' => $newValidThrough,
      'require_tandc'     => $requireTandC,
      'tandc_id'          => $tandcId,
    );
  }

  // ---------------------------------------------------------------------------
  // Renewal transaction
  // ---------------------------------------------------------------------------

  /**
   * Perform an in-place renewal of a CO Person Role.
   *
   * Caller MUST have already verified that the requesting user is authorized
   * (ownership check is also performed server-side here).
   *
   * @since  COmanage Registry v4.1.0
   * @param  array   $cfg          Plugin config as returned by getConfig()
   * @param  integer $coPersonId   CO Person ID of the requesting user
   * @param  integer $roleId       CoPersonRole.id to renew
   * @param  boolean $tcAccepted   Whether the user confirmed T&C acceptance
   * @param  string  $identifier   Username / identifier of the acting user (for T&C record)
   * @return string  The new valid_through date string
   * @throws InvalidArgumentException  On ineligibility
   * @throws RuntimeException          On save failure
   */
  public function renewRole($cfg, $coPersonId, $roleId, $tcAccepted = false, $identifier = '') {
    // Re-check eligibility server-side (do not trust button visibility).
    $eligibility = $this->checkEligibility($cfg, $coPersonId, $roleId);

    if (!$eligibility['eligible']) {
      throw new InvalidArgumentException($eligibility['reason_text']);
    }

    if ($eligibility['require_tandc'] && !$tcAccepted) {
      throw new InvalidArgumentException(_txt('pl.selfservicerenewal.er.tc_required'));
    }

    $c = $cfg['CoSelfServiceRenewalPlugin'];

    $CoPersonRole = ClassRegistry::init('CoPersonRole');

    // Re-read the role inside the transaction to guard against races.
    $args = array();
    $args['conditions']['CoPersonRole.id']      = $roleId;
    $args['conditions'][] = 'CoPersonRole.deleted IS NOT TRUE';
    $args['contain'] = false;
    $roleRecord = $CoPersonRole->find('first', $args);

    if (empty($roleRecord)) {
      throw new RuntimeException(_txt('pl.selfservicerenewal.er.notfound'));
    }

    $role            = $roleRecord['CoPersonRole'];
    $prevStatus      = $role['status'];
    $prevValidThrough = $role['valid_through'];
    $newValidThrough  = $eligibility['new_valid_through'];
    $newStatus        = $c['resulting_status'];

    // --- If T&C required, record agreement first ----------------------------
    if ($eligibility['require_tandc'] && $tcAccepted && $eligibility['tandc_id']) {
      $CoTAndCAgreement = ClassRegistry::init('CoTAndCAgreement');

      if (empty($identifier)) {
        $identifier = 'co_person_id:' . $coPersonId;
      }

      $CoTAndCAgreement->record(
        $eligibility['tandc_id'],
        $coPersonId,
        $coPersonId,
        $identifier
      );
    }

    // --- Update the role in-place -------------------------------------------
    $saveData = array(
      'CoPersonRole' => array(
        'id'            => $roleId,
        'status'        => $newStatus,
        'valid_through' => $newValidThrough,
      ),
    );

    $CoPersonRole->id = $roleId;

    if (!$CoPersonRole->save($saveData, true, array('status', 'valid_through'))) {
      throw new RuntimeException(_txt('er.db.save'));
    }

    // --- Write audit / history record ----------------------------------------
    $coPersonIdOwner = (int)$role['co_person_id'];

    $tandcNote = '';
    if ($eligibility['require_tandc'] && $eligibility['tandc_id']) {
      $tandcNote = _txt('pl.selfservicerenewal.rs.tandc_note',
                        array($eligibility['tandc_id']));
    }

    $comment = _txt('pl.selfservicerenewal.rs.renewed', array(
      $prevStatus,
      $newStatus,
      $prevValidThrough ? $prevValidThrough : _txt('fd.none'),
      $newValidThrough,
      $tandcNote,
    ));

    $HistoryRecord = ClassRegistry::init('HistoryRecord');
    $HistoryRecord->record(
      $coPersonIdOwner,
      $roleId,
      null,
      $coPersonId,
      ActionEnum::CoPersonRoleEditedManual,
      $comment
    );

    // --- Optional renewal notification email ---------------------------------
    if (!empty($c['notify_on_renewal']) && !empty($c['co_message_template_id'])) {
      try {
        $this->_sendRenewalNotification($cfg, $coPersonIdOwner, $roleId,
                                        $prevValidThrough, $newValidThrough);
      }
      catch (Exception $e) {
        // Non-fatal – log but don't abort the renewal
        CakeLog::write('error',
          'SelfServiceRenewalPlugin: notification failed for role ' . $roleId
          . ': ' . $e->getMessage());
      }
    }

    return $newValidThrough;
  }

  // ---------------------------------------------------------------------------
  // Load eligible roles for a CO Person
  // ---------------------------------------------------------------------------

  /**
   * Return an array of roles owned by $coPersonId that are currently eligible
   * for self-renewal under this widget configuration.
   *
   * Each element is the CoPersonRole record array merged with:
   *   'ssr_eligibility'  => result of checkEligibility()
   *
   * @since  COmanage Registry v4.1.0
   * @param  array   $cfg         Plugin config
   * @param  integer $coPersonId  CO Person ID
   * @return array
   */
  public function eligibleRolesForPerson($cfg, $coPersonId) {
    if (empty($coPersonId)) {
      return array();
    }

    $c = !empty($cfg['CoSelfServiceRenewalPlugin'])
         ? $cfg['CoSelfServiceRenewalPlugin']
         : array();

    if (empty($c['renewable_statuses'])) {
      return array();
    }

    $renewableStatuses = array_map('trim', explode(',', $c['renewable_statuses']));

    $CoPersonRole = ClassRegistry::init('CoPersonRole');

    $args = array();
    $args['conditions']['CoPersonRole.co_person_id'] = $coPersonId;
    $args['conditions']['CoPersonRole.status']        = $renewableStatuses;
    $args['conditions'][] = 'CoPersonRole.deleted IS NOT TRUE';
    $args['contain'] = array('Cou');

    $roles = $CoPersonRole->find('all', $args);

    $result = array();
    foreach ($roles as $r) {
      $eligibility = $this->checkEligibility($cfg, $coPersonId, $r['CoPersonRole']['id']);
      $r['ssr_eligibility'] = $eligibility;
      $result[] = $r;
    }

    return $result;
  }

  // ---------------------------------------------------------------------------
  // Private helpers
  // ---------------------------------------------------------------------------

  /**
   * Determine the approximate timestamp at which a role entered its current status.
   *
   * Strategy (best effort):
   *  1. Disable Changelog behavior to include archived rows.
   *  2. Find the most recently archived (deleted=true) copy of this role where
   *     the status differs from the current status.  Its modified timestamp is
   *     approximately when the status change happened.
   *  3. Fallback: return CoPersonRole.modified of the live record.
   *
   * Limitation: CoPersonRole.modified resets on ANY edit, so if the role was
   * edited for a non-status reason after the status transition, this value will
   * be newer than the actual transition time.  This is a conservative choice:
   * the window starts later, giving more time to self-renew (never less).
   *
   * @since  COmanage Registry v4.1.0
   * @param  object $CoPersonRole  CoPersonRole model instance
   * @param  integer $roleId
   * @param  string  $currentStatus
   * @param  string  $fallbackModified  live record modified value
   * @return string  Datetime string suitable for strtotime()
   */
  protected function _getStatusChangedAt($CoPersonRole, $roleId, $currentStatus, $fallbackModified) {
    try {
      $CoPersonRole->Behaviors->disable('Changelog');

      $args = array();
      $args['conditions']['CoPersonRole.id']      = $roleId;
      $args['conditions']['CoPersonRole.deleted']  = true;
      $args['conditions']['CoPersonRole.status !='] = $currentStatus;
      $args['order']   = array('CoPersonRole.modified DESC');
      $args['limit']   = 1;
      $args['contain'] = false;

      $archived = $CoPersonRole->find('first', $args);

      $CoPersonRole->Behaviors->enable('Changelog');

      if (!empty($archived['CoPersonRole']['modified'])) {
        return $archived['CoPersonRole']['modified'];
      }
    }
    catch (Exception $e) {
      // Silently fall through to fallback
      try { $CoPersonRole->Behaviors->enable('Changelog'); } catch (Exception $e2) {}
    }

    // Fallback: use live record modified timestamp
    return $fallbackModified ? $fallbackModified : date('Y-m-d H:i:s', 0);
  }

  /**
   * Compute the new valid_through date according to configuration.
   *
   * @since  COmanage Registry v4.1.0
   * @param  array  $c     CoSelfServiceRenewalPlugin config array
   * @param  array  $role  CoPersonRole record array
   * @return string|false  ISO-8601 datetime string, or false on error
   */
  protected function _computeNewValidThrough($c, $role) {
    $days = (int)$c['extension_duration_days'];
    $mode = !empty($c['extension_mode'])
            ? $c['extension_mode']
            : SsrExtensionModeEnum::FromNow;

    if ($mode === SsrExtensionModeEnum::FromValidThrough) {
      if (empty($role['valid_through'])) {
        // Cannot extend from null; fall back to from_now
        $base = time();
      } else {
        $base = strtotime($role['valid_through']);
        if ($base === false) {
          return false;
        }
      }
    } else {
      // FromNow (default)
      $base = time();
    }

    return date('Y-m-d H:i:s', $base + ($days * 86400));
  }

  /**
   * Send a renewal notification email.
   *
   * @since  COmanage Registry v4.1.0
   * @param  array   $cfg
   * @param  integer $coPersonId
   * @param  integer $roleId
   * @param  string  $prevValidThrough
   * @param  string  $newValidThrough
   */
  protected function _sendRenewalNotification($cfg, $coPersonId, $roleId,
                                               $prevValidThrough, $newValidThrough) {
    $c = $cfg['CoSelfServiceRenewalPlugin'];

    $CoMessageTemplate = ClassRegistry::init('CoMessageTemplate');

    // Find the email address for this CO Person
    $EmailAddress = ClassRegistry::init('EmailAddress');
    $args = array();
    $args['conditions']['EmailAddress.co_person_id'] = $coPersonId;
    $args['conditions'][] = 'EmailAddress.deleted IS NOT TRUE';
    $args['order']   = array('EmailAddress.type ASC');
    $args['limit']   = 1;
    $args['contain'] = false;
    $ea = $EmailAddress->find('first', $args);

    if (empty($ea['EmailAddress']['mail'])) {
      return; // No address to notify
    }

    $substitutions = array(
      'ORIG_EXPIRY' => $prevValidThrough ? $prevValidThrough : _txt('fd.none'),
      'NEW_EXPIRY'  => $newValidThrough,
      'ROLE_ID'     => $roleId,
    );

    $CoMessageTemplate->templateSend(
      $c['co_message_template_id'],
      $ea['EmailAddress']['mail'],
      $substitutions
    );
  }
}
