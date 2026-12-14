<?php
// The destinations this module provides
// returns a associative arrays with keys 'destination', 'description', and 'edit_url'
function queues_destinations() {
	//get the list of all exisiting
	$results = queues_list(true);

	//return an associative array with destination and description
	if (isset($results)) {
		foreach($results as $result){
			$exten = $result['0'];
			$descr = $result['1'];
			$extens[] = ['destination' => 'ext-queues,'.$exten.',1', 'description' => $exten.' '.$descr, 'edit_url' => 'config.php?display=queues&view=form&extdisplay='.urlencode((string) $exten)];
		}
	}

	if (isset($extens))
		return $extens;
	else
		return null;
}

function queues_getdest($exten) {
	return ['ext-queues,'.$exten.',1'];
}

function queues_getdestinfo($dest) {
	global $active_modules;

	if (str_starts_with(trim((string) $dest), 'ext-queues,')) {
		$exten = explode(',',(string) $dest);
		$exten = $exten[1];
		$thisexten = queues_get($exten);
		if (empty($thisexten)) {
			return [];
		} else {
			//$type = isset($active_modules['announcement']['type'])?$active_modules['announcement']['type']:'setup';
			return ['description' => sprintf(_("Queue %s : %s"),$exten,$thisexten['name']), 'edit_url' => 'config.php?display=queues&view=form&extdisplay='.urlencode($exten)];
		}
	} else {
		return false;
	}
}

function queues_recordings_usage($recording_id) {
	$usage_arr = [];
    global $active_modules;
	global $db;
	$sql = "SELECT `extension`, `descr` FROM `queues_config` WHERE `callconfirm_id` = ? OR `agentannounce_id` = ? OR `joinannounce_id` = ?";
	$sth = $db->prepare($sql);
	$sth->execute([$recording_id, $recording_id, $recording_id]);
	$results = $sth->fetchAll(PDO::FETCH_ASSOC);
	if (empty($results)) {
		return [];
	} else {
		//$type = isset($active_modules['queues']['type'])?$active_modules['queues']['type']:'setup';
		foreach ($results as $result) {
			$usage_arr[] = ['url_query' => 'config.php?display=queues&extdisplay='.urlencode((string) $result['extension']), 'description' => sprintf(_("Queue: %s"),$result['descr'])];
		}
		return $usage_arr;
	}
}

function queues_ivr_usage($ivr_id) {
	$usage_arr = [];
 	global $active_modules;
	global $db;
	$sql = "SELECT `extension`, `descr` FROM `queues_config` WHERE `ivr_id` = ?";
	$results = $db->getAll($sql, [$ivr_id], DB_FETCHMODE_ASSOC);
	if (empty($results)) {
		return [];
	} else {
		foreach ($results as $result) {
			$usage_arr[] = ['url_query' => 'config.php?display=queues&extdisplay='.urlencode((string) $result['extension']), 'description' => sprintf(_("Queue: %s"),$result['descr'])];
		}
		return $usage_arr;
	}
}

function queues_check_extensions($exten=true) {
	global $active_modules;

	$extenlist = [];
	$params = [];
	global $db;
	if (is_array($exten) && empty($exten)) {
		return $extenlist;
	}
	$sql = "SELECT extension, descr FROM queues_config ";
	if (is_array($exten)) {
		$sql .= "WHERE extension in (".implode(",",array_fill(0,count($exten),"?")).")";
		$params = array_values($exten);
	}
	$sql .= " ORDER BY extension";
	$results = $db->getAll($sql,$params,DB_FETCHMODE_ASSOC);

	//$type = isset($active_modules['queues']['type'])?$active_modules['queues']['type']:'setup';
	if (empty($results)) {
		return [];
	}
	foreach ($results as $result) {
		$thisexten = $result['extension'];
		$extenlist[$thisexten]['description'] = sprintf(_("Queue: %s"),$result['descr']);
		$extenlist[$thisexten]['status'] = _('INUSE');
		$extenlist[$thisexten]['edit_url'] = 'config.php?display=queues&view=form&extdisplay='.urlencode((string) $thisexten);
	}
	return $extenlist;
}

function queues_check_destinations($dest=true) {
	global $active_modules;

	$destlist = [];
	$params = [];
	global $db;
	if (is_array($dest) && empty($dest)) {
		return $destlist;
	}
	$sql = "SELECT extension, descr, dest FROM queues_config";
	if ($dest !== true) {
		$sql .= " WHERE dest in (".implode(",",array_fill(0,count($dest),"?")).")";
		$params = array_values($dest);
	}
	$sql .= " ORDER BY extension";

	$results = $db->getAll($sql,$params,DB_FETCHMODE_ASSOC);
	//$type = isset($active_modules['announcement']['type'])?$active_modules['announcement']['type']:'setup';

	foreach ($results as $result) {
		$thisdest = $result['dest'];
		$thisid   = $result['extension'];
		$destlist[] = ['dest' => $thisdest, 'description' => sprintf(_("Queue: %s (%s)"),$result['descr'],$thisid), 'edit_url' => 'config.php?display=queues&view=form&extdisplay='.urlencode((string) $thisid)];
	}
	return $destlist;
}

function queue_change_destination($old_dest, $new_dest) {
	global $db;
	$sql = "UPDATE queues_config SET dest = ? WHERE dest = ?";
	$sth = $db->prepare($sql);
	$result = $sth->execute([$new_dest, $old_dest]);
}