<?php

namespace IcemanFx\Seocheckup\Core;

use IcemanFx\Seocheckup\Core\Check\Check;
use IcemanFx\Seocheckup\Core\Check\Content;
use IcemanFx\Seocheckup\Core\Check\Headings;
use IcemanFx\Seocheckup\Core\Check\Images;
use IcemanFx\Seocheckup\Core\Check\Keyword;
use IcemanFx\Seocheckup\Core\Check\Links;
use IcemanFx\Seocheckup\Core\Check\OpenGraph;
use IcemanFx\Seocheckup\Core\Check\Readability;
use IcemanFx\Seocheckup\Core\Check\Technical;
use IcemanFx\Seocheckup\Core\Check\TitleDesc;
use IcemanFx\Seocheckup\Core\Check\Url;
use IcemanFx\Seocheckup\Core\Check\Wdf;

/** Runs all checks on a prepared context and returns the report. */
final class Analyzer
{
    /** @param list<string> $stopwords */
    public static function run(Context $context, array $stopwords = [], string $xRobotsHeader = ''): Report
    {
        $report = new Report();
        $technical = new Technical();
        $technical->xRobots = $xRobotsHeader;
        /** @var list<Check> $checks */
        $checks = [new TitleDesc(), new OpenGraph(), new Url(), new Headings(), new Content(), new Images(), new Links(), $technical, new Keyword(), new Readability(), new Wdf($stopwords)];
        foreach ($checks as $check) {
            $check->run($context, $report);
        }
        $report->time = time();

        return $report;
    }
}
