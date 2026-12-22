<?php
/*
	Redaxo-Addon SEO-CheckUp
	Übersichtsliste (Artikel oder URL-Addon), gemeinsame Seite
	v1.8
	by Falko Müller @ 2019-2024
	package: redaxo5

	Erwartet: $listType ('article'|'url'), $listClang, $listProfile
*/

use IcemanFx\Seocheckup\Rex5\Messages;
use IcemanFx\Seocheckup\Rex5\Service;

$config = Service::config();

$columns = array();
	foreach (array('title', 'desc', 'h1', 'h2', 'words') as $c) { if (@$config['be_seo_culist_'.$c] == 'checked') { $columns[] = $c; } }
	if (@$config['be_seo_culist_links'] == 'checked' && (@$config['be_seo_checks_links'] == 'checked' || @$config['be_seo_checks_selection'] != 'checked')) { $columns[] = 'links'; }
	if (@$config['be_seo_culist_wdf'] == 'checked' && (@$config['be_seo_checks_wdf'] == 'checked' || @$config['be_seo_checks_selection'] != 'checked')) { $columns[] = 'wdf'; }
	$order = array('title' => 0, 'desc' => 1, 'h1' => 2, 'h2' => 3, 'links' => 4, 'words' => 5, 'wdf' => 6);
	usort($columns, function($a, $b) use ($order) { return $order[$a] - $order[$b]; });

$labels = array(
	'name' => $this->i18n('a1544_bas_list_name'), 'title' => $this->i18n('a1544_bas_list_title'), 'desc' => $this->i18n('a1544_bas_list_desc'),
	'h1' => $this->i18n('a1544_bas_list_h1'), 'h2' => $this->i18n('a1544_bas_list_h2'), 'links' => $this->i18n('a1544_bas_list_links'),
	'words' => $this->i18n('a1544_bas_list_words'), 'wdf' => $this->i18n('a1544_bas_list_wdf'), 'result' => $this->i18n('a1544_bas_list_result'),
	'keyword' => $this->i18n('a1544_seo_keyword'), 'refresh' => $this->i18n('a1544_seo_refresh'), 'notfound' => $this->i18n('a1544_search_notfound'),
);
$flesch = (@$config['be_seo_checks_flesch'] == 'checked' || @$config['be_seo_checks_selection'] != 'checked');
$delay = max(1, intval(@$config['be_seo_queue_delay'] ?: 2)) * 1000;

$jsConfig = array(
	'api' => 'index.php?rex-api-call=a1544_seocheckup&_csrf_token='.rex_csrf_token::factory('a1544_seocheckup')->getValue(),
	'type' => $listType, 'clang' => intval($listClang), 'profile' => intval($listProfile),
	'columns' => $columns, 'labels' => $labels, 'flesch' => $flesch, 'delay' => $delay,
);
$name = ($listType == 'url') ? $this->i18n('a1544_bas_list_url') : $this->i18n('a1544_bas_list_article');
?>
<section class="rex-page-section">
	<div class="panel panel-default" id="sc-list">
		<header class="panel-heading"><div class="panel-title"><?php echo $this->i18n('a1544_overview').' '.$this->i18n($listType == 'url' ? 'a1544_urlcheckup' : 'a1544_default'); ?></div></header>

		<div class="sc-toolbar">
			<div class="sc-tool-left">
				<button type="button" class="btn btn-save sc-all"><i class="rex-icon fa-stethoscope"></i> Alle prüfen</button>
				<label class="sc-switch"><input type="checkbox" class="sc-onlyopen" checked> nur ungeprüfte und veraltete</label>
				<button type="button" class="btn btn-default sc-dups" title="Doppelte Titel, Beschreibungen und H1 (aus den gespeicherten Ergebnissen)">Doppelte Inhalte</button>
					<label class="sc-switch sc-onlydups-wrap" style="display:none"><input type="checkbox" class="sc-onlydups"> nur doppelte zeigen</label>
			</div>
			<div class="sc-tool-right">
				<span class="sc-info sc-small"></span>
				<div class="input-group sbeg">
					<input class="form-control sc-search" type="text" maxlength="50" placeholder="Suchbegriff" value="">
					<span class="input-group-btn"><a class="btn btn-popup form-control-btn sc-reset" title="Suche zurücksetzen ..."><i class="rex-icon fa-close"></i></a></span>
				</div>
			</div>
		</div>

		<div class="sc-queue" style="display:none">
			<div class="sc-qbar"><i class="sc-qprog"></i></div>
			<div class="sc-qline"><span class="sc-qtext"></span> <button type="button" class="btn btn-default btn-xs sc-stop" style="display:none">Stopp</button></div>
			<p class="sc-small">Es wird immer nur ein Eintrag nach dem anderen geprüft, mit Pause dazwischen. Bei Serverproblemen hält die Prüfung selbst an.</p>
		</div>
		<div class="sc-dupbox" style="display:none"></div>

		<table class="table table-striped table-hover sc-table">
			<thead>
				<tr>
					<th class="rex-table-id">ID</th>
					<th class="seoculist-nowrap"><a href="#" class="sc-sort" data-sort="name"><?php echo $name; ?> <i class="rex-icon fa-sort"></i></a></th>
					<?php foreach ($columns as $c) { echo '<th>'.$labels[$c].'</th>'; } ?>
					<th class="seoculist-nowrap"><a href="#" class="sc-sort" data-sort="score"><?php echo $labels['result']; ?> <i class="rex-icon fa-sort"></i></a></th>
					<th><?php echo $labels['keyword']; ?></th>
				</tr>
			</thead>
			<tbody class="sc-rows"></tbody>
			<tfoot><tr><td colspan="20" align="center"><span class="sc-loading" style="display:none">Wird geladen ...</span><ul class="addon_list-pagination pagination sc-pages"></ul></td></tr></tfoot>
		</table>
	</div>
</section>

<div class="modal fade seocu-modal" id="seocu-modal" tabindex="-1" role="dialog"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">
	<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button><div class="modal-title"></div></div>
	<div class="modal-body seocheckup"></div>
	<div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal"><?php echo $this->i18n('a1544_seo_modal_close'); ?></button></div>
</div></div></div>

<script>
window.seocuMessages = <?php echo Messages::json(); ?>;
window.seocuConfig = <?php echo json_encode(array('titlePx' => intval(@$config['be_seo_title_maxpx'] ?: 600), 'descPx' => intval(@$config['be_seo_desc_maxpx'] ?: 600), 'descLines' => intval(@$config['be_seo_desc_lines'] ?: 2))); ?>;
jQuery(function(){ SeoCU.initList(<?php echo json_encode($jsConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>); });
</script>
