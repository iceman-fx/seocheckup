<?php

namespace IcemanFx\Seocheckup;

use Override;
use Redaxo\Core\Addon\Addon;
use Redaxo\Core\Addon\OwnedSchema;
use Redaxo\Core\Backend\MainPage;
use Redaxo\Core\Backend\Page;
use Redaxo\Core\Content\Article;
use Redaxo\Core\Content\ExtensionPoint\ArticleContentUpdated;
use Redaxo\Core\Content\ExtensionPoint\ArticleStatusChanged;
use Redaxo\Core\Content\ExtensionPoint\ArticleUpdated;
use Redaxo\Core\Content\ExtensionPoint\ContentPageSidebar;
use Redaxo\Core\Core;
use Redaxo\Core\Database\Column;
use Redaxo\Core\Database\ForeignKey;
use Redaxo\Core\Database\Table;
use Redaxo\Core\ExtensionPoint\Extension;
use Redaxo\Core\ExtensionPoint\ExtensionLevel;
use Redaxo\Core\Filesystem\File;
use Redaxo\Core\Http\Request;
use Redaxo\Core\Language\Language;
use Redaxo\Core\Security\Permission;
use Redaxo\Core\View\Asset;

/** SEO-CheckUp: prüft die Livedaten eines Artikels und zeigt das Ergebnis in der Sidebar und in einer Übersicht. */
final class SeocheckupAddon extends Addon
{
    public const string PERM = 'seocheckup[]';
    public const string PERM_CONFIG = 'seocheckup[config]';
    /** nur das Panel in der Sidebar des Artikels, ohne Menüseite, Übersicht, Dubletten und "Alle prüfen" */
    public const string PERM_SIDEBAR = 'seocheckup[sidebar_only]';
    public const string TABLE = 'rex_seocheckup';

    /** Vorgaben (Schlüssel wie unter REDAXO 5), Stopwörter kommen aus data/stopwords.txt */
    public const array DEFAULTS = [
        'be_seo' => 'checked', 'be_seo_opened' => '', 'be_seo_sidebar_priority' => '', 'be_seo_offlinekeywords' => '', 'be_seo_offlinearts' => '',
        'be_seo_culist_count' => '20', 'be_seo_culist_title' => 'checked', 'be_seo_culist_desc' => 'checked', 'be_seo_culist_snippet' => '', 'be_seo_culist_h1' => 'checked',
        'be_seo_culist_h2' => '', 'be_seo_culist_links' => '', 'be_seo_culist_words' => 'checked', 'be_seo_culist_wdf' => '',
        'be_seo_title_min' => '50', 'be_seo_title_max' => '60', 'be_seo_title_words' => '6', 'be_seo_desc_min' => '130', 'be_seo_desc_max' => '160', 'be_seo_desc_words' => '12',
        'be_seo_content_words' => '300', 'be_seo_content_words_dec' => '0', 'be_seo_density_min' => '2', 'be_seo_density_max' => '5', 'be_seo_url_max' => '55', 'be_seo_url_depths' => '3', 'be_seo_links' => '3',
        'be_seo_hyphenator' => '', 'be_seo_removeblock_header' => '', 'be_seo_removeblock_footer' => '', 'be_seo_removeblock_nav' => '',
        'be_seo_checks_selection' => 'none', 'be_seo_checks_titledesc' => 'checked', 'be_seo_checks_opengraph' => 'checked', 'be_seo_checks_url' => 'checked', 'be_seo_checks_header' => 'checked',
        'be_seo_checks_content' => 'checked', 'be_seo_checks_links' => 'checked', 'be_seo_checks_images' => 'checked', 'be_seo_checks_density' => '', 'be_seo_checks_wdf' => 'checked',
        'be_seo_checks_flesch' => '', 'be_seo_checks_technical' => 'checked', 'be_seo_checks_bolds' => 'checked',
        'be_seo_title_maxpx' => '600', 'be_seo_desc_maxpx' => '600', 'be_seo_desc_lines' => '2', 'be_seo_min_pause' => '20', 'be_seo_queue_delay' => '2',
        'be_seo_wdf_countwords' => '20', 'be_seo_wdf_skipshortwords' => '',
    ];

    #[Override]
    public function boot(): void
    {
        if (!Core::isBackend()) {
            return;
        }

        Permission::register(self::PERM);
        Permission::register(self::PERM_CONFIG);
        Permission::register(self::PERM_SIDEBAR);

        // Änderungen am Artikel merken, damit ein Ergebnis als veraltet erkannt wird (auch ohne Berechtigung des ändernden Benutzers)
        Extension::register(ArticleContentUpdated::class, static function (ArticleContentUpdated $ep): string {
            Store::touch($ep->article->id, $ep->article->languageId);

            return (string) $ep->subject;
        });
        Extension::register(ArticleStatusChanged::class, static function (ArticleStatusChanged $ep): mixed {
            Store::touch($ep->article->id, $ep->article->languageId);

            return $ep->subject;
        });
        Extension::register(ArticleUpdated::class, static function (ArticleUpdated $ep): mixed {
            Store::touch($ep->article->id, $ep->article->languageId);

            return $ep->subject;
        });

        if (!self::maySidebar()) {
            return;
        }

        $page = Request::request('page', 'string');
        $onContent = str_starts_with($page, 'content/');
        $onAddon = 'seocheckup' === explode('/', $page)[0] && Core::getUser()?->hasPerm(self::PERM);
        if ($onContent || $onAddon) {
            Asset::addCssFile($this->getAssetsUrl('seocheckup.css'));
            Asset::addJsFile($this->getAssetsUrl('seocheckup.js'));
        }
        if ($onAddon) {
            Asset::addJsFile($this->getAssetsUrl('seocheckup-list.js'));
        }

        // Sidebar des Artikels
        if ($onContent && 'checked' === (Service::config()['be_seo'] ?? '')) {
            $level = 'checked' === (Service::config()['be_seo_sidebar_priority'] ?? '') ? ExtensionLevel::Late : ExtensionLevel::Early;
            Extension::register(ContentPageSidebar::class, static fn (ContentPageSidebar $ep): string => Sidebar::render($ep), $level);
        }
    }

    /** Sidebar im Artikel: das Recht "seocheckup" schließt das Recht "sidebar_only" ein. */
    public static function maySidebar(): bool
    {
        $user = Core::getUser();

        return null !== $user && ($user->hasPerm(self::PERM) || $user->hasPerm(self::PERM_SIDEBAR));
    }

    /** Darf der aktuelle Benutzer diesen Artikel in dieser Sprache sehen (Sprach- und Strukturrechte)? */
    public static function mayAccess(int $id, int $clang): bool
    {
        $user = Core::getUser();
        if (null === $user) {
            return false;
        }
        if ($user->admin) {
            return true;
        }
        $article = Article::get($id, $clang);

        return null !== $article && ($user->getComplexPerm('language')?->hasPerm($clang) ?? false) && ($user->getComplexPerm('structure')?->hasCategoryPerm($article->categoryId ?? 0) ?? false);
    }

    #[Override]
    public function getPages(): iterable
    {
        $default = new Page('default', 'Artikel-CheckUp')->setSubPath($this->getPath('pages/default.php'));
        // bei mehreren Sprachen je Sprache ein eigener Reiter
        if (Language::count() > 1) {
            $user = Core::getUser();
            foreach (Language::getAll() as $language) {
                if (null === $user || $user->getComplexPerm('language')?->hasPerm($language->id)) {
                    $default->addSubpage(new Page('clang-' . $language->id, $language->name)->setSubPath($this->getPath('pages/default.php')));
                }
            }
        }

        yield new MainPage('addons', $this->name, 'SEO-CheckUp')
            ->setPath($this->getPath('pages/index.php'))
            ->setRequiredPermissions(self::PERM)
            ->setIcon('rex-icon fa-stethoscope')
            ->addSubpage($default)
            ->addSubpage(new Page('config', 'Einstellungen')->setSubPath($this->getPath('pages/config.php'))->setRequiredPermissions(self::PERM_CONFIG)->setItemAttr('data-align', 'end'))
            ->addSubpage(new Page('help', 'Hilfe')->setSubPath($this->getPath('pages/help.php'))->setItemAttr('data-align', 'end'));
    }

    #[Override]
    public function install(): void
    {
        // Vorgaben nur bei neuer Installation; vorhandene Werte aus REDAXO 5 bleiben
        if (!$this->hasConfig('config')) {
            $this->setConfig('config', self::DEFAULTS + ['be_seo_wdf_stopwords' => trim((string) File::get($this->getPath('data/stopwords.txt')))]);
        }

        Table::get(self::TABLE)
            ->ensureColumn(Column::int('article_id', unsigned: true))
            ->ensureColumn(Column::int('language_id', unsigned: true))
            ->ensureColumn(Column::varchar('keyword', 255, default: ''))
            ->ensureColumn(Column::smallint('result', unsigned: true, default: 0))
            ->ensureColumn(Column::mediumtext('data', nullable: true))
            ->ensureColumn(Column::int('checked_at', unsigned: true, default: 0))
            // Zeitpunkt der letzten Änderung des Artikels (REDAXO 6 setzt das Änderungsdatum des Artikels nicht bei Inhaltsänderungen)
            ->ensureColumn(Column::int('changed_at', unsigned: true, default: 0))
            ->setPrimaryKey(['article_id', 'language_id'])
            ->ensureForeignKeyTo('rex_article_translation', ['article_id' => 'article_id', 'language_id' => 'language_id'], onDelete: ForeignKey::CASCADE)
            ->ensure();
    }

    #[Override]
    public function getOwnedSchema(): OwnedSchema
    {
        return new OwnedSchema(tables: [self::TABLE]);
    }
}
