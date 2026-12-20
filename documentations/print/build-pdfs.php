<?php

/**
 * Builds the printable PDFs of documentations/ with the dompdf and
 * league/commonmark that Laravel already has (no new package).
 *
 * Run from anywhere:   php documentations/print/build-pdfs.php
 * Output:              documentations/print/*.pdf
 *
 * Printable on A4: custodian card, keyboard shortcuts, user manual (one PDF per
 * chapter), recovery guide, acceptance form, start here, downtime procedure,
 * training plan, maintenance calendar. Edit $jobs to add one.
 * A screenshot that is not in documentations/screenshots/ yet is printed as its
 * caption ("[Screenshot: ...]"), never as a broken image.
 *
 * This is a documentation tool: it is not part of the system and never runs on
 * the server.
 */

use Dompdf\Dompdf;
use Dompdf\Options;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;

$docs = realpath(__DIR__.'/..');
require realpath($docs.'/../system/vendor/autoload.php');
ini_set('memory_limit', '512M');

$environment = new Environment(['html_input' => 'allow', 'allow_unsafe_links' => false]);
$environment->addExtension(new CommonMarkCoreExtension);
$environment->addExtension(new GithubFlavoredMarkdownExtension);
$converter = new MarkdownConverter($environment);

/** [source file, output name, how to split] */
$jobs = [
    ['custodian/custodian-card.md', 'custodian-card', null],
    ['users/keyboard-shortcuts.md', 'keyboard-shortcuts', null],
    ['users/user-manual.md', 'user-manual', 'chapters'],
    ['custodian/recovery-guide.md', 'recovery-guide', null],
    ['handover/acceptance-form.md', 'acceptance-form', null],
    ['custodian/start-here.md', 'start-here', null],
    ['custodian/downtime-procedure.md', 'downtime-procedure', null],
    ['handover/training-plan.md', 'training-plan', null],
    ['handover/maintenance-calendar.md', 'maintenance-calendar', null],
];

$css = <<<'CSS'
@page { size: A4; margin: 14mm 14mm 16mm 14mm; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 9pt; line-height: 1.35; color: #111; }
h1 { font-size: 17pt; margin: 0 0 6pt 0; color: #1F3864; }
h2 { font-size: 13pt; margin: 12pt 0 5pt 0; color: #1F3864; border-bottom: 1px solid #1F3864; }
h3 { font-size: 10.5pt; margin: 9pt 0 3pt 0; color: #1F3864; }
h4 { font-size: 9.5pt; margin: 7pt 0 2pt 0; }
p { margin: 3pt 0 5pt 0; }
ul, ol { margin: 2pt 0 5pt 0; padding-left: 16pt; }
li { margin: 1pt 0; }
table { border-collapse: collapse; width: 100%; margin: 4pt 0 7pt 0; page-break-inside: auto; }
tr { page-break-inside: avoid; }
th { background: #1F3864; color: #fff; text-align: left; padding: 3pt 4pt; border: 1px solid #1F3864; font-size: 8.5pt; }
td { padding: 3pt 4pt; border: 1px solid #999; vertical-align: top; font-size: 8.5pt; }
code { font-family: "DejaVu Sans Mono", monospace; font-size: 8pt; background: #eee; }
pre { font-family: "DejaVu Sans Mono", monospace; font-size: 7.5pt; background: #f2f2f2; border: 1px solid #ccc; padding: 4pt; white-space: pre-wrap; }
blockquote { margin: 4pt 0 6pt 0; padding: 3pt 7pt; border-left: 3px solid #E0A800; background: #FFF6D6; }
blockquote p { margin: 1pt 0; }
hr { border: 0; border-top: 1px solid #999; margin: 6pt 0; }
.missing { border: 1px dashed #888; background: #f5f5f5; color: #444; font-style: italic; padding: 8pt; margin: 4pt 0 6pt 0; text-align: center; }
img { max-width: 100%; }
.pb { page-break-after: always; height: 0; }
CSS;

function render_pdf(string $markdown, string $title, string $outFile, string $docs, MarkdownConverter $converter, string $css, string $sourceDir): void
{
    $markdown = preg_replace('/^<!--\s*pagebreak\s*-->\s*$/m', "\n<div class=\"pb\"></div>\n", $markdown);
    $html = (string) $converter->convert($markdown);

    // A screenshot that does not exist yet prints as its caption.
    $html = preg_replace_callback('/<img\s+[^>]*>/i', function (array $m) use ($docs, $sourceDir) {
        preg_match('/src="([^"]*)"/i', $m[0], $src);
        preg_match('/alt="([^"]*)"/i', $m[0], $alt);
        $path = realpath($sourceDir.'/'.html_entity_decode($src[1] ?? ''));
        if ($path && is_file($path) && str_starts_with($path, $docs)) {
            return '<img src="'.htmlspecialchars($path, ENT_QUOTES).'" alt="'.($alt[1] ?? '').'">';
        }

        return '<div class="missing">[Screenshot: '.($alt[1] ?? 'not taken yet').']</div>';
    }, $html);

    // Links are printed as their text (a printed page cannot be clicked).
    $html = preg_replace('/<a\s+[^>]*>(.*?)<\/a>/is', '$1', $html);

    $options = new Options;
    $options->set('chroot', $docs);
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');
    $options->set('fontDir', sys_get_temp_dir());
    $options->set('fontCache', sys_get_temp_dir());
    $options->set('tempDir', sys_get_temp_dir());

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml('<html><head><meta charset="utf-8"><style>'.$css.'</style></head><body>'.$html.'</body></html>');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    $canvas = $dompdf->getCanvas();
    $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
    $label = $title.' · system v1.0.0';
    $canvas->page_text(40, $canvas->get_height() - 28, $label.'    Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.35, 0.35, 0.35]);

    file_put_contents($outFile, $dompdf->output());
    echo sprintf("%-46s %2d page(s)\n", basename($outFile), $dompdf->getCanvas()->get_page_count());
}

foreach ($jobs as [$source, $name, $split]) {
    $file = $docs.'/'.$source;
    if (! is_file($file)) {
        echo "SKIPPED (missing): $source\n";

        continue;
    }
    $markdown = str_replace("\r\n", "\n", (string) file_get_contents($file));
    $sourceDir = dirname($file);
    preg_match('/^# (.+)$/m', $markdown, $t);
    $title = $t[1] ?? $name;

    if ($split === 'chapters') {
        // Everything before "## Chapter 1" is the intro; each "## Chapter N –" (and a closing
        // "## Common to everyone") becomes its own PDF so a chapter prints alone.
        $parts = preg_split('/^(?=## (?:Chapter \d+|Common to everyone))/m', $markdown);
        array_shift($parts);
        foreach ($parts as $part) {
            preg_match('/^## Chapter (\d+) [–-] (.+)$/mu', $part, $c);
            $slug = isset($c[1])
                ? 'chapter-'.$c[1].'-'.trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(explode('(', $c[2])[0])), '-')
                : 'common';
            $heading = isset($c[1]) ? 'Chapter '.$c[1].' – '.$c[2] : 'Common to everyone';
            $body = preg_replace('/^## /', '# ', $part, 1);
            render_pdf($body, $title.' · '.$heading, $docs.'/print/'.$name.'-'.$slug.'.pdf', $docs, $converter, $css, $sourceDir);
        }

        continue;
    }

    // The custodian card must stay on one A4 page: tighter margins and lines.
    $extra = $name === 'custodian-card' ? '@page { margin: 9mm 12mm 12mm 12mm; } body { font-size: 8.5pt; line-height: 1.22; } td, th { font-size: 8pt; padding: 2pt 4pt; } p { margin: 2pt 0 4pt 0; }' : '';
    render_pdf($markdown, $title, $docs.'/print/'.$name.'.pdf', $docs, $converter, $css.$extra, $sourceDir);
}
