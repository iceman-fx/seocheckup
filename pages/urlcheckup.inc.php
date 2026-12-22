<?php
/*
	Redaxo-Addon SEO-CheckUp
	URL-Addon-CheckUp: Übersichtsliste
	v1.8
	by Falko Müller @ 2019-2024
	package: redaxo5
*/

//DB-Spalten des URL-Addons auf SEOCU prüfen & ggf. erweitern
rex_sql_table::get(rex::getTable('url_generator_url'))
	->ensureColumn(new rex_sql_column('seocu_keyword', 'varchar(255)'))
	->ensureColumn(new rex_sql_column('seocu_result', 'varchar(100)'))
	->ensureColumn(new rex_sql_column('seocu_data', 'text'))
	->ensureColumn(new rex_sql_column('seocu_updatedate', 'varchar(50)'))
    ->alter();

//$subpage2 wird von index.php aus dem page-Pfad gelesen (z.B. urlprofile-2)
$listType = 'url';
$listClang = 0;
$listProfile = intval($subpage2);

require_once("list.inc.php");
