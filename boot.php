<?php
/*
	Redaxo-Addon SEO-CheckUp
	Boot (weitere Konfigurationen)
	v1.6.2
	by Falko Müller @ 2019-2021
	package: redaxo5
	
	Info:
	Basisdaten wie Autor, Version, Subpages etc. werden in der package.yml notiert.
	Klassen und lang-Dateien werden automatisch gefunden (Ordnernamen beachten).
	Dateibasierte Konfigurationswerte nicht hier vornehmen !!! -> rex_config dafür nutzen (siehe install.php) !!!
*/

//Variablen deklarieren
$mypage = $this->getProperty('package');
//$this->setProperty('name', 'Wert');

	//Berechtigungen deklarieren
	if (rex::isBackend() && is_object(rex::getUser())):
		rex_perm::register($mypage.'[]');
		rex_perm::register($mypage.'[sidebar_only]');		//nur das Panel in der Sidebar des Artikels, ohne Menüseite, Übersicht, Dubletten und "Alle prüfen"
		//rex_perm::register($mypage.'[admin]');
	endif;


//Userrechte prüfen
$isAdmin = ( is_object(rex::getUser()) AND (rex::getUser()->hasPerm($mypage.'[admin]') OR rex::getUser()->isAdmin()) ) ? true : false;


//Addon Einstellungen
$config = rex_addon::get($mypage)->getConfig('config');			//Addon-Konfig einladen
/*
if (!$this->hasConfig()):
    $this->setConfig('url', 'http://www.example.com');
    $this->setConfig('ids', [1, 4, 5]);
endif;
*/


//Funktionen einladen/definieren
//Global für Backend+Frontend
global $a1544_mypage;
$a1544_mypage = $mypage;

global $a1544_darkmode;
$a1544_darkmode = (rex_string::versionCompare(rex::getVersion(), '5.13.0-dev', '>=')) ? true : false;


require_once(rex_path::addon($mypage)."/functions/functions.inc.php");

//Backendfunktionen
if (rex::isBackend() && rex::getUser()):
	//Navigation bearbeiten
	$page = $this->getProperty('page');
	
		//Sprachauswahl zur Navigation hinzufügen
		if (count(rex_clang::getAll(false)) > 1):
			$cids = rex_clang::getAll();
			
			foreach ($cids as $id => $cid):
				if (rex::getUser()->getComplexPerm('clang')->hasPerm($id)):
					$page['subpages']['default']['subpages']['clang-'.$id] = ['title' => $cid->getName()];
				endif;
			endforeach;
		endif;
		
		
		// rex_string::versionCompare( preg_replace("/[^0-9\.]+/i", "", rex_addon::get('url')->getVersion() ), '2.0.0', '>=')
		
		//URL-Addon in Navigation berücksichtigen
		if ( rex_addon::get('url')->isAvailable() && rex_string::versionCompare( rex_addon::get('url')->getVersion(), '2.0.0-dev', '>=') ):
			//URL-Addon-Profile als Subnavi ausgeben
			$sql = "SELECT DISTINCT(t1.profile_id), t2.namespace FROM ".rex::getTable('url_generator_url')." AS t1 INNER JOIN ".rex::getTable('url_generator_profile')." AS t2 ON t1.profile_id = t2.id ORDER BY t2.namespace ASC, t1.profile_id ASC";
			$db = rex_sql::factory();
			$db->setQuery($sql);

			if ($db->getRows() > 0):
				for ($i=0; $i < $db->getRows(); $i++):
					$eid = intval($db->getValue('t1.profile_id'));
					$title = aFM_maskChar($db->getValue('t2.namespace'));
					
					$page['subpages']['urlcheckup']['subpages']['urlprofile-'.$eid] = ['title' => $title];
					
					$db->next();
				endfor;
			endif;
			
		else:
			//URL-Addon ab v2.x nicht verfügbar
			unset($page['subpages']['urlcheckup']);
		endif;
		
	
	
	$this->setProperty('page', $page);


	//Assets
	$currentPage = rex_be_controller::getCurrentPage();
	if (strpos($currentPage, 'content/') === 0 || strpos($currentPage, $mypage) === 0):
		$av = '?v='.$this->getVersion().'-'.@filemtime($this->getAssetsPath('seocheckup.js'));		//Versionsparameter: nach einem Update laedt der Browser die neuen Dateien
			rex_view::addCssFile($this->getAssetsUrl('seocheckup.css').$av);
		rex_view::addJsFile($this->getAssetsUrl('seocheckup.js').$av);
	endif;
	if (strpos($currentPage, $mypage) === 0):
		rex_view::addCssFile($this->getAssetsUrl('style.css').$av);
		if ($a1544_darkmode) { rex_view::addCssFile($this->getAssetsUrl('style-darkmode.css').$av); }
		rex_view::addJsFile($this->getAssetsUrl('seocheckup-list.js').$av);
	endif;


	//SEO-CheckUp in der Sidebar des Artikels
	if (@$config['be_seo'] == "checked"):
		rex_extension::register('PACKAGES_INCLUDED', function($ep){
			global $a1544_mypage;
			$config = rex_addon::get($a1544_mypage)->getConfig('config');
			$prio = (@$config['be_seo_sidebar_priority'] == "checked") ? rex_extension::LATE : rex_extension::EARLY;
			rex_extension::register('STRUCTURE_CONTENT_SIDEBAR', array('IcemanFx\\Seocheckup\\Rex5\\Sidebar', 'render'), $prio);

			//nach Änderungen am Content meldet die Seite dem Panel, dass neu geprüft werden soll
			foreach (array("SLICE_ADDED", "SLICE_DELETED", "SLICE_UPDATED", "SLICE_MOVE") as $e):
				rex_extension::register($e, function($ep){
					return $ep->getSubject()."<script>window.seocuChanged = true;</script>";
				}, rex_extension::EARLY);
			endforeach;
		}, rex_extension::LATE);
	endif;
endif;


//Frontendfunktionen
if (!rex::isBackend()):
	//require_once(rex_path::addon($mypage)."/functions/functions_fe.inc.php");
	
	//CSS/Skripte einbinden
	//rex_extension::register('OUTPUT_FILTER', 'a1544_addAssets');
endif;
?>