<?php
/*
	Redaxo-Addon SEO-CheckUp
	Artikel-CheckUp: Übersichtsliste
	v1.8
	by Falko Müller @ 2019-2024
	package: redaxo5
*/

//$subpage2 wird von index.php aus dem page-Pfad gelesen (z.B. clang-2)
$listType = 'article';
$listClang = intval($subpage2);
$listProfile = 0;

require_once("list.inc.php");
