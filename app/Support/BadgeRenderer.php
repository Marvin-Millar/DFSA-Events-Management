<?php

namespace App\Support;

use App\Models\Attendee;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

class BadgeRenderer
{
    /** Approved DFSA badge size, taken from the supplied artwork. */
    public const WIDTH_MM = 100.0;

    public const HEIGHT_MM = 135.0;

    private const MM_TO_PT = 72 / 25.4;

    /** @param Collection<int, Attendee>|Attendee $attendees */
    public static function pdf(Collection|Attendee $attendees): string
    {
        $attendees = $attendees instanceof Attendee
            ? Attendee::whereKey($attendees->getKey())->with('event')->get()
            : $attendees;

        if ($attendees instanceof EloquentCollection) {
            $attendees->loadMissing('event');
        }

        $badges = $attendees->map(fn (Attendee $a) => static::badgeData($a))->all();

        $html = View::make('pdf.badge', ['badges' => $badges])->render();

        $options = new Options;
        $options->setChroot([base_path()]);
        $options->setIsRemoteEnabled(false);   // everything is embedded as data: URIs
        $options->setDefaultFont('jost');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper([
            0, 0,
            round(self::WIDTH_MM * self::MM_TO_PT, 2),
            round(self::HEIGHT_MM * self::MM_TO_PT, 2),
        ]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();

        return $dompdf->output();
    }

    /* ------------------------------------------------------------ typography */

    /**
     * Width of a string in millimetres, measured against the real font file.
     * GD reports TrueType metrics at 96 dpi; letter-spacing is added on top
     * because dompdf applies it per gap, not per glyph.
     */
    protected static function textWidthMm(string $text, float $pt, string $font, float $letterSpacingPt = 0): float
    {
        $box = imagettfbbox($pt, 0, $font, $text);
        $px = abs($box[2] - $box[0]);

        return $px * 25.4 / 96
            + $letterSpacingPt * max(0, mb_strlen($text) - 1) * 25.4 / 72;
    }

    /** Largest point size at which $text fits inside $lines rows of $maxMm. */
    protected static function fitSize(
        string $text,
        float $maxMm,
        float $maxPt,
        float $minPt,
        string $font,
        float $letterSpacingPt = 0,
        int $lines = 1,
    ): float {
        // 0.94 leaves a little slack: wrapping breaks on words, so a two-line
        // block never uses the full width of both rows.
        $budget = $maxMm * $lines * ($lines > 1 ? 0.88 : 1.0);

        for ($pt = $maxPt; $pt > $minPt; $pt -= 0.5) {
            if (static::textWidthMm($text, $pt, $font, $letterSpacingPt) <= $budget) {
                return $pt;
            }
        }

        return $minPt;
    }

    protected static function font(string $weight): string
    {
        return resource_path("fonts/Jost-{$weight}.ttf");
    }

    /** @return array<string, mixed> */
    protected static function badgeData(Attendee $attendee): array
    {
        $event = $attendee->event;

        $name = mb_strtoupper($attendee->full_name);
        $company = mb_strtoupper((string) $attendee->company);

        return [
            'name' => $name,
            'name_size' => static::fitSize($name, 88, 25, 10, static::font('Medium'), 0.3).'pt',
            'position' => $position = mb_strtoupper((string) $attendee->position),
            'position_size' => static::fitSize($position ?: ' ', 84, 13, 7.5, static::font('Medium'), 0.4).'pt',
            'company' => $company,
            // A company name that fits on one line sits on the design's baseline;
            // anything longer drops a size and wraps onto a second line between
            // the two white rules.
            ...static::companyType($company),
            'type' => mb_strtoupper($attendee->attendee_type->getLabel()),
            'headline' => $headline = mb_strtoupper($event->badge_headline),
            'headline_size' => static::fitSize($headline, 86, 11.5, 7, static::font('Bold'), 0.2).'pt',
            'subtitle' => mb_strtoupper((string) $event->badge_subtitle),
            'qr' => QrCode::dataUri(route('contact-card.show', $attendee->contact_token), 600, 0),
            'partner_logo' => static::partnerLogo($event->partner_logo),
        ];
    }

    /**
     * The company block is laid out by hand rather than left to wrap: dompdf
     * will not tighten Jost's generous default leading, so two wrapped lines
     * fall through the lower white rule. Each line gets its own absolute row.
     *
     * @return array{company_rows: array<int, array{text: string, top: string}>, company_size: string}
     */
    protected static function companyType(string $company): array
    {
        if ($company === '') {
            return ['company_rows' => [], 'company_size' => '12pt'];
        }

        $font = static::font('Medium');

        // Distance from a div's top edge to the top of its glyphs, in mm per pt.
        $offset = fn (float $pt): float => 0.283 * $pt;

        if (static::textWidthMm($company, 12, $font, 0.5) <= 64) {
            return [
                'company_size' => '12pt',
                'company_rows' => [[
                    'text' => $company,
                    'top' => round(118.6 - $offset(12), 2).'mm',
                ]],
            ];
        }

        for ($pt = 9.5; $pt >= 6.5; $pt -= 0.5) {
            $rows = static::wrap($company, 64, $pt, $font, 0.5);

            if (count($rows) <= 2) {
                break;
            }
        }

        $rows = array_slice($rows, 0, 2);
        $tops = [117.4, 120.9];

        return [
            'company_size' => $pt.'pt',
            'company_rows' => array_map(
                fn (string $text, int $i) => [
                    'text' => $text,
                    'top' => round($tops[$i] - $offset($pt), 2).'mm',
                ],
                $rows,
                array_keys($rows),
            ),
        ];
    }

    /**
     * Greedy word wrap against real font metrics.
     *
     * @return array<int, string>
     */
    protected static function wrap(string $text, float $maxMm, float $pt, string $font, float $ls = 0): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current.' '.$word;

            if (static::textWidthMm($candidate, $pt, $font, $ls) <= $maxMm || $current === '') {
                $current = $candidate;

                continue;
            }

            $lines[] = $current;
            $current = $word;
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    protected static function partnerLogo(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'image/jpeg',
        };

        return 'data:'.$mime.';base64,'.base64_encode($disk->get($path));
    }

    /** The DFSA mark, embedded so dompdf never has to fetch anything. */
    public static function dfsaLogo(): string
    {
        return 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/dfsa-logo-badge.png')));
    }
}
