<?php
/*
	Redaxo-Addon SEO-CheckUp
	Verwaltung: Einstellungen (config)
	v1.6.8
	by Falko Müller @ 2019-2024
	package: redaxo5
*/

//Variablen deklarieren
$form_error = 0;

//Schutz vor fremd ausgelösten Anfragen (CSRF)
$scCsrf = rex_csrf_token::factory('a1544_config');
if ($func == "save" && isset($_POST['submit']) && !$scCsrf->isValid()):
	echo rex_view::error('Das Formular ist abgelaufen. Bitte die Seite neu laden und erneut speichern.');
	$func = '';
endif;

//Formular dieser Seite verarbeiten
if ($func == "save" && isset($_POST['submit'])):
	//Konfig speichern
	$newCfg = $this->getConfig('config');												//alte Config laden

	$newCfg = array_merge($newCfg, [													//neue Werte der Standardfelder hinzufügen
		'be_seo'					=> rex_post('be_seo'),
		'be_seo_opened'				=> rex_post('be_seo_opened'),
		'be_seo_sidebar_priority'	=> rex_post('be_seo_sidebar_priority'),
		'be_seo_offlinekeywords'	=> rex_post('be_seo_offlinekeywords'),
		'be_seo_offlinearts'		=> rex_post('be_seo_offlinearts'),
		'be_seo_culist_count'		=> rex_post('be_seo_culist_count', 'int'),
		'be_seo_culist_title'		=> rex_post('be_seo_culist_title'),
		'be_seo_culist_desc'		=> rex_post('be_seo_culist_desc'),
		'be_seo_culist_snippet'		=> rex_post('be_seo_culist_snippet'),
		'be_seo_culist_h1'			=> rex_post('be_seo_culist_h1'),
		'be_seo_culist_h2'			=> rex_post('be_seo_culist_h2'),
		'be_seo_culist_links'		=> rex_post('be_seo_culist_links'),
		'be_seo_culist_words'		=> rex_post('be_seo_culist_words'),
		'be_seo_culist_wdf'			=> rex_post('be_seo_culist_wdf'),
		'be_seo_title_min'			=> rex_post('be_seo_title_min', 'int'),
		'be_seo_title_max'			=> rex_post('be_seo_title_max', 'int'),		
		'be_seo_title_words'		=> rex_post('be_seo_title_words', 'int'),
		'be_seo_desc_min'			=> rex_post('be_seo_desc_min', 'int'),
		'be_seo_desc_max'			=> rex_post('be_seo_desc_max', 'int'),
		'be_seo_desc_words'			=> rex_post('be_seo_desc_words', 'int'),
		'be_seo_content_words'		=> rex_post('be_seo_content_words', 'int'),
		'be_seo_content_words_dec'	=> rex_post('be_seo_content_words_dec', 'int'),
		'be_seo_density_min'		=> rex_post('be_seo_density_min', 'int'),
		'be_seo_density_max'		=> rex_post('be_seo_density_max', 'int'),
		'be_seo_url_max'			=> rex_post('be_seo_url_max', 'int'),
		'be_seo_url_depths'			=> rex_post('be_seo_url_depths', 'int'),
		'be_seo_links'				=> rex_post('be_seo_links', 'int'),
		'be_seo_hyphenator'			=> rex_post('be_seo_hyphenator'),
		'be_seo_removeblock_header'	=> rex_post('be_seo_removeblock_header'),
		'be_seo_removeblock_footer'	=> rex_post('be_seo_removeblock_footer'),
		'be_seo_removeblock_nav'	=> rex_post('be_seo_removeblock_nav'),
		'be_seo_checks_selection'	=> rex_post('be_seo_checks_selection'),
		'be_seo_checks_titledesc'	=> rex_post('be_seo_checks_titledesc'),
		'be_seo_checks_opengraph'	=> rex_post('be_seo_checks_opengraph'),
		'be_seo_checks_url'			=> rex_post('be_seo_checks_url'),
		'be_seo_checks_header'		=> rex_post('be_seo_checks_header'),
		'be_seo_checks_content'		=> rex_post('be_seo_checks_content'),
		'be_seo_checks_links'		=> rex_post('be_seo_checks_links'),
		'be_seo_checks_images'		=> rex_post('be_seo_checks_images'),
		'be_seo_checks_density'		=> rex_post('be_seo_checks_density'),
		'be_seo_checks_wdf'			=> rex_post('be_seo_checks_wdf'),
		'be_seo_checks_flesch'		=> rex_post('be_seo_checks_flesch'),
		'be_seo_checks_technical'	=> rex_post('be_seo_checks_technical'),
		'be_seo_checks_bolds'		=> rex_post('be_seo_checks_bolds'),
		'be_seo_title_maxpx'		=> rex_post('be_seo_title_maxpx', 'int'),
		'be_seo_desc_maxpx'			=> rex_post('be_seo_desc_maxpx', 'int'),
		'be_seo_desc_lines'			=> rex_post('be_seo_desc_lines', 'int'),
		'be_seo_min_pause'			=> rex_post('be_seo_min_pause', 'int'),
		'be_seo_queue_delay'		=> rex_post('be_seo_queue_delay', 'int'),
		'be_seo_wdf_stopwords'		=> rex_post('be_seo_wdf_stopwords'),
		'be_seo_wdf_countwords'		=> rex_post('be_seo_wdf_countwords'),
		'be_seo_wdf_skipshortwords'	=> rex_post('be_seo_wdf_skipshortwords'),
	]);

	//Schalter nur als "checked" oder leer ablegen, Zahlen auf sinnvolle Bereiche begrenzen
	foreach ($newCfg as $k => $v):
		if (strpos($k, 'be_seo') === 0 && !in_array($k, ['be_seo_wdf_stopwords', 'be_seo_checks_selection']) && !is_int($v)):
			$newCfg[$k] = ($v === 'checked') ? 'checked' : '';
		endif;
	endforeach;
	$newCfg['be_seo_checks_selection'] = ($newCfg['be_seo_checks_selection'] === 'checked') ? 'checked' : 'none';
	$newCfg['be_seo_wdf_stopwords'] = mb_substr((string) $newCfg['be_seo_wdf_stopwords'], 0, 20000);
	$limits = ['be_seo_culist_count' => [10, 50], 'be_seo_title_min' => [0, 300], 'be_seo_title_max' => [0, 500], 'be_seo_title_words' => [0, 50], 'be_seo_desc_min' => [0, 500], 'be_seo_desc_max' => [0, 1000], 'be_seo_desc_words' => [0, 99],
		'be_seo_content_words' => [0, 5000], 'be_seo_content_words_dec' => [0, 9999], 'be_seo_density_max' => [0, 50], 'be_seo_url_max' => [0, 500], 'be_seo_url_depths' => [0, 20], 'be_seo_links' => [0, 99],
		'be_seo_title_maxpx' => [200, 1200], 'be_seo_desc_maxpx' => [200, 1200], 'be_seo_desc_lines' => [1, 5], 'be_seo_min_pause' => [3, 3600], 'be_seo_queue_delay' => [1, 600], 'be_seo_wdf_countwords' => [10, 30]];
	foreach ($limits as $k => $range):
		if (array_key_exists($k, $newCfg)):
			$newCfg[$k] = max($range[0], min($range[1], intval($newCfg[$k])));
		endif;
	endforeach;

	$res = $this->setConfig('config', $newCfg);											//Config speichern (ersetzt komplett die alte Config)

	//Rückmeldung
	echo ($res) ? rex_view::info($this->i18n('a1544_settings_saved')) : rex_view::warning($this->i18n('a1544_error'));
endif;


//reload Konfig
$config = $this->getConfig('config');
	$config = aFM_maskArray($config);
?>



<script type="text/javascript">setTimeout(function() { jQuery('.alert-info').fadeOut(); }, 5000);</script>

<?php
//kleine Helfer fuer das Markup (Schalter, Zahlenfelder)
$scToggle = function ($name, $label, $hint = '', $default = false) use ($config) {
	$on = isset($config[$name]) ? ($config[$name] != '') : $default;
	return '<div class="checkbox toggle"><label for="'.$name.'"><input type="checkbox" name="'.$name.'" id="'.$name.'" value="checked" '.($on ? 'checked' : '').' /> '.$label.'</label>'.($hint != '' ? '<span class="infoblock">'.$hint.'</span>' : '').'</div>';
};
$scNumber = function ($name, $label, $unit, $default, $hint = '', $max = 4) use ($config) {
	$val = (isset($config[$name]) && $config[$name] !== '') ? intval($config[$name]) : $default;
	return '<dl class="rex-form-group form-group"><dt><label for="'.$name.'">'.$label.'</label></dt><dd><div class="input-group" style="width:100%"><input type="text" name="'.$name.'" id="'.$name.'" value="'.$val.'" maxlength="'.$max.'" class="form-control" />'.($unit != '' ? '<span class="input-group-addon">'.$unit.'</span>' : '').'</div>'.($hint != '' ? '<span class="infoblock">'.$hint.'</span>' : '').'</dd></dl>';
};
$scFoot = '<footer class="panel-footer"><div class="btn-toolbar"><input class="btn btn-save" type="submit" name="submit" title="'.$this->i18n('a1544_save').'" value="'.$this->i18n('a1544_save').'" /></div></footer>';
?>

<form action="index.php?page=<?php echo rex_escape($page); ?>" method="post" enctype="multipart/form-data">
<input type="hidden" name="subpage" value="<?php echo rex_escape($subpage); ?>" />
<input type="hidden" name="func" value="save" />
<?php echo $scCsrf->getHiddenField(); ?>

<section class="rex-page-section">

<div class="row">
	<div class="col-lg-6">
		<div class="panel panel-default">
				<header class="panel-heading"><div class="panel-title">Sidebar im Artikel</div></header>
				<div class="panel-body">
				<?php
				echo $scToggle('be_seo', $this->i18n('a1544_config_seo_info'));
				echo $scToggle('be_seo_opened', $this->i18n('a1544_config_seo_opened_info'));
				echo $scToggle('be_seo_sidebar_priority', $this->i18n('a1544_config_seo_sidebar_priority_info'));
				?>
				</div>
				<?php echo $scFoot; ?>
			</div>
	</div>
	<div class="col-lg-6">
		<div class="panel panel-default">
				<header class="panel-heading"><div class="panel-title">Abrufintervalle</div></header>
				<div class="panel-body">
				<?php
				echo $scNumber('be_seo_min_pause', 'Pause zwischen zwei Prüfungen', 'Sek.', 20, 'Mindestabstand, bevor derselbe Artikel erneut live abgerufen wird. Nach Serverfehlern pausiert die Prüfung automatisch 2, 5 und 10 Minuten.');
				echo $scNumber('be_seo_queue_delay', 'Pause bei "Alle prüfen"', 'Sek.', 2, 'Die Übersicht prüft nur einen Eintrag nach dem anderen. Auf schwachen Servern die Pause erhöhen.', 3);
				?>
				</div>
				<?php echo $scFoot; ?>
			</div>
	</div>
</div>

<dl class="rex-form-group form-group"><dt></dt></dl>

<div class="panel panel-success">
	<header class="panel-heading"><div class="panel-title">Übersicht und Prüfungen</div></header>
	<div class="panel-body">
		<div class="row">
			<div class="col-lg-6">
				<div class="panel panel-default">
				<header class="panel-heading"><div class="panel-title">Übersicht</div></header>
				<div class="panel-body">
				<dl class="rex-form-group form-group">
					<dt><label for="be_seo_culist_count"><?php echo $this->i18n('a1544_config_seo_culist_count'); ?></label></dt>
					<dd>
						<select size="1" name="be_seo_culist_count" class="form-control" id="be_seo_culist_count" style="max-width:120px">
						<?php
						$cnt = (@$config['be_seo_culist_count'] == '') ? 25 : intval(@$config['be_seo_culist_count']);
						for ($i=10; $i<=50; $i=$i+5): echo '<option value="'.$i.'" '.(($cnt == $i) ? 'selected' : '').'>'.$i.'</option>'; endfor;
						?>
						</select>
					</dd>
				</dl>
				<?php
				echo $scToggle('be_seo_offlinearts', $this->i18n('a1544_config_seo_offlinearts_info'));
				echo $scToggle('be_seo_offlinekeywords', $this->i18n('a1544_config_seo_offlinekeywords_info'));
				?>
				<h4 class="gb-config-subhead">Angezeigte Spalten</h4>
				<?php
				echo $scToggle('be_seo_culist_title', $this->i18n('a1544_config_seo_culist_cols_title'));
				echo $scToggle('be_seo_culist_desc', $this->i18n('a1544_config_seo_culist_cols_desc'));
				echo $scToggle('be_seo_culist_h1', $this->i18n('a1544_config_seo_culist_cols_h1'));
				echo $scToggle('be_seo_culist_h2', $this->i18n('a1544_config_seo_culist_cols_h2'));
				echo $scToggle('be_seo_culist_links', $this->i18n('a1544_config_seo_culist_cols_links').' '.$this->i18n('a1544_config_seo_culist_checkmustactive'));
				echo $scToggle('be_seo_culist_words', $this->i18n('a1544_config_seo_culist_cols_words'));
				echo $scToggle('be_seo_culist_wdf', $this->i18n('a1544_config_seo_culist_cols_wdf').' '.$this->i18n('a1544_config_seo_culist_checkmustactive'));
				?>
				</div>
			</div>
			</div>
			<div class="col-lg-6">
				<div class="panel panel-default">
				<header class="panel-heading"><div class="panel-title">Prüfungen</div></header>
				<div class="panel-body">
				<dl class="rex-form-group form-group">
					<dt><label for=""><?php echo $this->i18n('a1544_config_seo_checks_selection'); ?></label></dt>
					<dd>
						<div class="radio toggle switch">
							<label for="seochecks1"><input name="be_seo_checks_selection" type="radio" value="none" id="seochecks1" <?php echo (@$config['be_seo_checks_selection'] != "checked") ? 'checked' : ''; ?> data-fid="all" /> <?php echo $this->i18n('a1544_config_seo_checks_selection_info1'); ?></label>
							<label for="seochecks2"><input name="be_seo_checks_selection" type="radio" value="checked" id="seochecks2" <?php echo (@$config['be_seo_checks_selection'] == "checked") ? 'checked' : ''; ?> data-fid="individual" /> <?php echo $this->i18n('a1544_config_seo_checks_selection_info2'); ?></label>
						</div>
					</dd>
				</dl>
				<div class="hiddencontent" id="checks_selection">
					<?php
					echo $scToggle('be_seo_checks_titledesc', $this->i18n('a1544_config_seo_checks_titledesc'));
					echo $scToggle('be_seo_checks_opengraph', $this->i18n('a1544_config_seo_checks_opengraph'));
					echo $scToggle('be_seo_checks_url', $this->i18n('a1544_config_seo_checks_url'));
					echo $scToggle('be_seo_checks_header', $this->i18n('a1544_config_seo_checks_header'));
					echo $scToggle('be_seo_checks_content', $this->i18n('a1544_config_seo_checks_content'));
					echo $scToggle('be_seo_checks_links', $this->i18n('a1544_config_seo_checks_links'));
					echo $scToggle('be_seo_checks_images', $this->i18n('a1544_config_seo_checks_images'));
					echo $scToggle('be_seo_checks_density', $this->i18n('a1544_config_seo_checks_density'));
					echo $scToggle('be_seo_checks_wdf', $this->i18n('a1544_config_seo_checks_wdf'));
					echo $scToggle('be_seo_checks_technical', 'Technik (noindex, Canonical, Sprache, Viewport, strukturierte Daten)', '', true);
					echo $scToggle('be_seo_checks_bolds', 'Hervorhebungen (bold/strong)', '', true);
					echo $scToggle('be_seo_checks_flesch', $this->i18n('a1544_config_seo_checks_flesch'));
					?>
				</div>
				<h4 class="gb-config-subhead">Seite beim Prüfen bereinigen</h4>
				<?php
				echo $scToggle('be_seo_removeblock_header', $this->i18n('a1544_config_seo_removeblock_header'));
				echo $scToggle('be_seo_removeblock_footer', $this->i18n('a1544_config_seo_removeblock_footer'));
				echo $scToggle('be_seo_removeblock_nav', $this->i18n('a1544_config_seo_removeblock_nav'));
				echo $scToggle('be_seo_hyphenator', $this->i18n('a1544_config_seo_hyphenator'));
				?>
				</div>
			</div>
			</div>
		</div>
	</div>
	<footer class="panel-footer">
		<div class="btn-toolbar">
			<?php echo '<input class="btn btn-save" type="submit" name="submit" title="'.$this->i18n('a1544_save').'" value="'.$this->i18n('a1544_save').'" />'; ?>
		</div>
	</footer>
</div>

<dl class="rex-form-group form-group"><dt></dt></dl>

<div class="panel panel-success">
	<header class="panel-heading"><div class="panel-title">Vorgaben WDF &amp; Grenzwerte</div></header>
	<div class="panel-body">
		<div class="row">
			<div class="col-lg-6">
				<div class="panel panel-default">
				<header class="panel-heading"><div class="panel-title">WDF (Wortverteilung)</div></header>
				<div class="panel-body">
				<dl class="rex-form-group form-group">
					<dt><label for="be_seo_wdf_stopwords"><?php echo $this->i18n('a1544_config_seo_wdf_stopwords'); ?></label></dt>
					<dd>
						<?php
						$stopwords = trim((string) rex_file::get(rex_addon::get($mypage)->getPath('data/stopwords.txt')));
						$swVal = (!isset($config['be_seo_wdf_stopwords'])) ? $stopwords : $config['be_seo_wdf_stopwords'];
						?>
						<textarea name="be_seo_wdf_stopwords" rows="8" id="be_seo_wdf_stopwords" class="form-control"><?php echo $swVal; ?></textarea>
						<span class="infoblock"><?php echo rex_i18n::rawmsg('a1544_config_seo_wdf_stopwords_info'); ?></span>
					</dd>
				</dl>
				<dl class="rex-form-group form-group">
					<dt><label for="be_seo_wdf_countwords"><?php echo $this->i18n('a1544_config_seo_wdf_countwords'); ?></label></dt>
					<dd>
						<select size="1" name="be_seo_wdf_countwords" class="form-control" id="be_seo_wdf_countwords" style="max-width:120px">
						<?php
						$wc = (@$config['be_seo_wdf_countwords'] == '') ? 20 : intval(@$config['be_seo_wdf_countwords']);
						for ($i=10; $i<=30; $i=$i+10): echo '<option value="'.$i.'" '.(($wc == $i) ? 'selected' : '').'>'.$i.'</option>'; endfor;
						?>
						</select>
					</dd>
				</dl>
				<?php echo $scToggle('be_seo_wdf_skipshortwords', $this->i18n('a1544_config_seo_wdf_skipshortwords_info')); ?>
				</div>
			</div>
			</div>
			<div class="col-lg-6">
				<div class="panel panel-default">
				<header class="panel-heading"><div class="panel-title">Grenzwerte</div></header>
				<div class="panel-body">
				<?php
				echo $scNumber('be_seo_title_maxpx', 'Seitentitel: Breite in der Suche', 'px max.', 600, 'Google kürzt nach Breite in Pixeln, nicht nach Zeichen.');
				echo $scNumber('be_seo_desc_maxpx', 'Beschreibung: Breite je Zeile', 'px', 600);
				echo $scNumber('be_seo_desc_lines', 'Beschreibung: Zeilen', 'Zeilen', 2, '', 1);
				echo $scNumber('be_seo_title_min', 'Seitentitel: Mindestlänge', 'Zeichen', 50, '', 3);
				echo $scNumber('be_seo_desc_min', 'Beschreibung: Mindestlänge', 'Zeichen', 130, '', 3);
				echo $scNumber('be_seo_title_words', $this->i18n('a1544_config_seo_title_words'), 'Wörter', 0, '', 2);
				echo $scNumber('be_seo_desc_words', $this->i18n('a1544_config_seo_desc_words'), 'Wörter', 0, '', 2);
				echo $scNumber('be_seo_content_words', $this->i18n('a1544_config_seo_content_words'), 'Wörter', 300, '', 4);
				echo $scNumber('be_seo_links', $this->i18n('a1544_config_seo_links'), 'Links', 3, '', 2);
				echo $scNumber('be_seo_url_max', $this->i18n('a1544_config_seo_url_max'), 'Zeichen', 55, '', 3);
				echo $scNumber('be_seo_url_depths', $this->i18n('a1544_config_seo_url_depths'), 'Ebenen', 3, '', 2);
				echo $scNumber('be_seo_density_max', 'Keyword-Dichte: Warnung ab', '%', 4, 'Nur eine Warnung bei zu hoher Dichte.', 2);
				?>
				</div>
			</div>
			</div>
		</div>
	</div>
	<footer class="panel-footer">
		<div class="btn-toolbar">
			<?php echo '<input class="btn btn-save" type="submit" name="submit" title="'.$this->i18n('a1544_save').'" value="'.$this->i18n('a1544_save').'" />'; ?>
		</div>
	</footer>
</div>

</section>

</form>

<script type="text/javascript">
jQuery('.hiddencontent').hide();
$("input[name=be_seo_checks_selection]").click(function(){
	if ($(this).attr('data-fid') == 'individual') { $('#checks_selection').show(); } else { $('#checks_selection').hide(); }
});
$("input[name=be_seo_checks_selection]:checked").trigger('click');
</script>
