<?php

namespace App\Service;

use App\Entity\Event;
use App\Enum\EventStatus;

/** Format iCalendar (RFC 5545), lu par Google Agenda, Outlook et Apple Calendrier */
class Ics
{
    /** @param iterable<Event> $events */
    public function render(iterable $events, string $name = 'SoftEvents'): string
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SoftEvents//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:'.self::escape($name)];
        foreach ($events as $e) {
            array_push($lines,
                'BEGIN:VEVENT',
                'UID:event-'.$e->getId().'@softevents',
                'DTSTAMP:'.self::utc($e->createdAt),
                'DTSTART:'.self::utc($e->startAt),
                'DTEND:'.self::utc($e->endAt),
                'SUMMARY:'.self::escape($e->title),
                'DESCRIPTION:'.self::escape((string) $e->description),
                'LOCATION:'.self::escape((string) $e->location),
                'STATUS:'.(EventStatus::Cancelled === $e->status ? 'CANCELLED' : 'CONFIRMED'),
                'END:VEVENT');
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(self::fold(...), $lines))."\r\n";
    }

    public function googleUrl(Event $e): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE', 'text' => $e->title, 'dates' => self::utc($e->startAt).'/'.self::utc($e->endAt),
            'details' => (string) $e->description, 'location' => (string) $e->location,
        ]);
    }

    public function outlookUrl(Event $e): string
    {
        return 'https://outlook.live.com/calendar/0/deeplink/compose?'.http_build_query([
            'subject' => $e->title, 'startdt' => $e->startAt->format(\DateTimeInterface::ATOM), 'enddt' => $e->endAt->format(\DateTimeInterface::ATOM),
            'body' => (string) $e->description, 'location' => (string) $e->location,
        ]);
    }

    private static function utc(\DateTimeImmutable $d): string
    {
        return $d->setTimezone(new \DateTimeZone('UTC'))->format('Ymd\THis\Z');
    }

    private static function escape(string $s): string
    {
        return str_replace(["\\", ';', ',', "\r\n", "\n", "\r"], ["\\\\", '\;', '\,', '\n', '\n', '\n'], $s);
    }

    /** Lignes de 75 octets au plus, sans couper un caractère UTF-8 */
    private static function fold(string $line): string
    {
        $out = '';
        while (\strlen($line) > 73) {
            $part = mb_strcut($line, 0, 73, 'UTF-8');
            $out .= $part."\r\n ";
            $line = substr($line, \strlen($part));
        }

        return $out.$line;
    }
}
