<?php

namespace App\Support;

use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendeeExport
{
    public const FULL = 'full';

    public const EVERLYTIC = 'everlytic';

    /** @return array<int, string> */
    public static function headings(string $variant = self::FULL): array
    {
        return $variant === self::EVERLYTIC
            ? ['Email', 'First Name', 'Last Name', 'Company', 'Mobile', 'Attendee Type', 'Province', 'Event', 'Status']
            : [
                'Event', 'Event dates', 'First name', 'Surname', 'Position', 'Company / Organisation',
                'Attendee type', 'Province', 'Email', 'Mobile', 'Dietary requirements',
                'Status', 'Reference', 'Registered at', 'Days attended', 'First check-in',
                'Check-in method', 'No show',
            ];
    }

    /** @return array<int, mixed> */
    public static function row(Attendee $attendee, string $variant = self::FULL): array
    {
        $event = $attendee->event;

        if ($variant === self::EVERLYTIC) {
            return [
                $attendee->email,
                $attendee->first_name,
                $attendee->last_name,
                $attendee->company,
                $attendee->mobile,
                $attendee->attendee_type?->getLabel(),
                $attendee->province?->getLabel(),
                $event?->name,
                $attendee->registration_status?->getLabel(),
            ];
        }

        $attendances = $attendee->attendances->sortBy('checked_in_at');
        $first = $attendances->first();

        return [
            $event?->name,
            $event?->date_range,
            $attendee->first_name,
            $attendee->last_name,
            $attendee->position,
            $attendee->company,
            $attendee->attendee_type?->getLabel(),
            $attendee->province?->getLabel(),
            $attendee->email,
            $attendee->mobile,
            $attendee->dietary_requirements,
            $attendee->registration_status?->getLabel(),
            $attendee->reference,
            $attendee->registered_at?->format('Y-m-d H:i'),
            $attendances->count(),
            $first?->checked_in_at?->format('Y-m-d H:i'),
            $first?->method?->getLabel(),
            $attendee->isNoShow() ? 'Yes' : 'No',
        ];
    }

    /** @param Collection<int, Attendee> $attendees */
    public static function csv(Collection $attendees, string $filename, string $variant = self::FULL): StreamedResponse
    {
        $attendees->loadMissing(['event.days', 'attendances']);

        return response()->streamDownload(function () use ($attendees, $variant) {
            $out = fopen('php://output', 'w');
            fputcsv($out, static::headings($variant));

            foreach ($attendees as $attendee) {
                fputcsv($out, static::row($attendee, $variant));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Excel workbook — the offline backup the registration desk prints or opens
     * on a laptop when the venue has no signal.
     *
     * @param  Collection<int, Attendee>  $attendees
     */
    public static function xlsx(Collection $attendees, string $filename, string $variant = self::FULL): BinaryFileResponse
    {
        $attendees->loadMissing(['event.days', 'attendances']);

        $path = tempnam(sys_get_temp_dir(), 'dfsa').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues(
            static::headings($variant),
            (new Style)->setFontBold()
        ));

        foreach ($attendees as $attendee) {
            $writer->addRow(Row::fromValues(array_map(
                fn ($value) => $value instanceof \BackedEnum ? $value->value : $value,
                static::row($attendee, $variant),
            )));
        }

        $writer->close();

        return response()->download($path, $filename)->deleteFileAfterSend();
    }

    public static function filename(?Event $event, string $suffix, string $extension): string
    {
        $stem = $event
            ? str($event->slug)->limit(40, '')->value()
            : 'dfsa-events';

        return "{$stem}-{$suffix}-".now()->format('Y-m-d').".{$extension}";
    }
}
