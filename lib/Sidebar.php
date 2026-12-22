<?php

namespace IcemanFx\Seocheckup\Rex5;

use rex;
use rex_csrf_token;
use rex_extension_point;
use rex_fragment;
use rex_i18n;
use rex_article;

/** The panel in the sidebar of the article editor. All content is built by seocheckup.js from the stored result. */
final class Sidebar
{
    public static function render(rex_extension_point $ep): string
    {
        $subject = (string) $ep->getSubject();
        $params = $ep->getParams();
        $id = (int) $params['article_id'];
        $clang = (int) $params['clang'];
        $config = Service::config();
        $user = rex::getUser();
        if (!$user || !($user->hasPerm('seocheckup[]') || $user->hasPerm('seocheckup[sidebar_only]'))) {
            return $subject;
        }

        $users = \rex_config::get(Service::ADDON, 'auto_users', []);
        $auto = (bool) ($users[(int) $user->getId()] ?? 1);
        $api = 'index.php?rex-api-call=a1544_seocheckup&_csrf_token=' . rex_csrf_token::factory('a1544_seocheckup')->getValue();
        $article = rex_article::get($id, $clang);
        $name = $article ? $article->getName() : '';
        $e = static function (string $s): string {
            return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        };

        $panel = '<div class="sc-panel seocheckup" data-api="' . $e($api) . '" data-type="article" data-id="' . $id . '" data-clang="' . $clang . '" data-auto="' . ($auto ? 1 : 0) . '" data-name="' . $e($name) . '">'
            . '<div class="sc-kw-row"><input class="form-control sc-kw" type="text" maxlength="255" placeholder="' . $e(rex_i18n::msg('a1544_seo_keyword')) . '"><a class="btn btn-popup sc-go" title="' . $e(rex_i18n::msg('a1544_seo_refresh')) . '"><i class="rex-icon fa-refresh"></i></a></div>'
            . '<label class="sc-switch"><input type="checkbox" class="sc-auto"> ' . $e('Automatisch prüfen') . '</label>'
            . '<div class="sc-state"></div><div class="sc-body"></div>'
            . '<button type="button" class="btn btn-primary sc-details" style="display:none">' . $e('Details & SERP-Vorschau …') . '</button>'
            . '<div class="sc-foot"></div></div>'
            . '<div class="modal fade seocu-modal" id="seocu-modal" tabindex="-1" role="dialog"><div class="modal-dialog modal-dialog-centered" role="document"><div class="modal-content">'
            . '<div class="modal-header"><button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button><div class="modal-title"></div></div>'
            . '<div class="modal-body seocheckup"></div><div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">' . $e(rex_i18n::msg('a1544_seo_modal_close')) . '</button></div>'
            . '</div></div></div>'
            . '<script>window.seocuMessages = ' . Messages::json() . '; window.seocuConfig = ' . json_encode(['titlePx' => (int) ($config['be_seo_title_maxpx'] ?? 600), 'descPx' => (int) ($config['be_seo_desc_maxpx'] ?? 600), 'descLines' => (int) ($config['be_seo_desc_lines'] ?? 2)]) . ';</script>';

        $fragment = new rex_fragment();
        $fragment->setVar('title', '<i class="rex-icon fa-stethoscope"></i> ' . rex_i18n::msg('a1544_seo_head'), false);
        $fragment->setVar('body', $panel, false);
        $fragment->setVar('article_id', $id, false);
        $fragment->setVar('clang', $clang, false);
        $fragment->setVar('ctype', $params['ctype'] ?? 1, false);
        $fragment->setVar('collapse', true);
        $fragment->setVar('collapsed', 'checked' !== ($config['be_seo_opened'] ?? ''));

        return $subject . $fragment->parse('core/page/section.php');
    }
}
