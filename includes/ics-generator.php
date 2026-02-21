<?php
/**
 * ICS Calendar File Generator (RFC 5545 Compliant)
 * Compatible with Google Calendar, Apple Calendar, Outlook
 */

class ICSGenerator
{
    private array $events = [];
    private string $calendarName;
    private string $timezone;

    public function __construct(string $calendarName = 'Marketing Calendar', string $timezone = 'America/New_York')
    {
        $this->calendarName = $calendarName;
        $this->timezone = $timezone;
    }

    public function addEvent(
        string $uid,
        string $summary,
        string $dtstart,
        ?string $dtend = null,
        string $description = '',
        string $location = '',
        ?int $reminderDays = null
    ): void {
        $this->events[] = [
            'uid'         => $uid,
            'summary'     => $summary,
            'dtstart'     => $dtstart,
            'dtend'       => $dtend,
            'description' => $description,
            'location'    => $location,
            'reminder'    => $reminderDays,
        ];
    }

    public function render(): string
    {
        $lines = [];
        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:2.0';
        $lines[] = 'PRODID:-//MarketingCalendarGenerator//EN';
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:PUBLISH';
        $lines[] = 'X-WR-CALNAME:' . $this->escape($this->calendarName);
        $lines[] = 'X-WR-TIMEZONE:' . $this->timezone;

        foreach ($this->events as $event) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $event['uid'];
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART;VALUE=DATE:' . $this->formatDate($event['dtstart']);

            if ($event['dtend']) {
                // ICS uses exclusive end date for VALUE=DATE, add 1 day
                $endDate = date('Ymd', strtotime($event['dtend'] . ' +1 day'));
                $lines[] = 'DTEND;VALUE=DATE:' . $endDate;
            } else {
                // Single-day event: end = start + 1 day
                $endDate = date('Ymd', strtotime($event['dtstart'] . ' +1 day'));
                $lines[] = 'DTEND;VALUE=DATE:' . $endDate;
            }

            $lines[] = $this->foldLine('SUMMARY:' . $this->escape($event['summary']));

            if ($event['description']) {
                $lines[] = $this->foldLine('DESCRIPTION:' . $this->escape($event['description']));
            }

            if ($event['location']) {
                $lines[] = $this->foldLine('LOCATION:' . $this->escape($event['location']));
            }

            // Status
            $lines[] = 'STATUS:CONFIRMED';
            $lines[] = 'TRANSP:TRANSPARENT';

            // Reminder alarm
            if ($event['reminder'] && $event['reminder'] > 0) {
                $lines[] = 'BEGIN:VALARM';
                $lines[] = 'TRIGGER:-P' . $event['reminder'] . 'D';
                $lines[] = 'ACTION:DISPLAY';
                $lines[] = 'DESCRIPTION:Reminder: ' . $this->escape($event['summary']);
                $lines[] = 'END:VALARM';
            }

            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        // Use CRLF line endings per RFC 5545
        return implode("\r\n", $lines) . "\r\n";
    }

    public function output(string $filename = 'marketing-calendar.ics'): void
    {
        $content = $this->render();

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($content));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo $content;
        exit;
    }

    public function getEventCount(): int
    {
        return count($this->events);
    }

    private function escape(string $text): string
    {
        $text = str_replace('\\', '\\\\', $text);
        $text = str_replace(';', '\\;', $text);
        $text = str_replace(',', '\\,', $text);
        $text = str_replace("\r\n", '\\n', $text);
        $text = str_replace("\r", '\\n', $text);
        $text = str_replace("\n", '\\n', $text);
        return $text;
    }

    private function formatDate(string $date): string
    {
        return date('Ymd', strtotime($date));
    }

    /**
     * Fold long lines at 75 octets per RFC 5545
     */
    private function foldLine(string $line, int $maxLen = 75): string
    {
        if (strlen($line) <= $maxLen) {
            return $line;
        }

        $result = '';
        $currentLine = '';

        for ($i = 0; $i < strlen($line); $i++) {
            $currentLine .= $line[$i];

            if (strlen($currentLine) >= $maxLen) {
                if ($result === '') {
                    $result = $currentLine;
                } else {
                    $result .= "\r\n " . $currentLine;
                }
                $currentLine = '';
            }
        }

        if ($currentLine !== '') {
            if ($result === '') {
                $result = $currentLine;
            } else {
                $result .= "\r\n " . $currentLine;
            }
        }

        return $result;
    }
}
