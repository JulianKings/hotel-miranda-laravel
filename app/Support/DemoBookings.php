<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Demo bookings that read like real ones: ordered before the stay, a check-out after the check-in, and a status that
 * matches today. The seeder and the 2026_12_10 data migration both use it.
 */
class DemoBookings
{
    /** Guest requests; the empty ones keep many bookings without a request, as in real life. */
    public const NOTES = [
        '', '', '', '', '',
        'Late check-in, arriving around 23:00.',
        'A quiet room away from the lift, please.',
        'Celebrating our anniversary.',
        'Travelling with a baby: a cot in the room, please.',
        'Early check-in if possible.',
        'Allergic to feathers: synthetic pillows, please.',
        'Vegetarian breakfast, please.',
        'We need a parking space for one car.',
        'Airport transfer on arrival, please.',
        'Twin beds instead of a double bed.',
        'Business trip: please invoice the company.',
    ];

    /** Demo guests: name and email. */
    public const GUESTS = [
        ['Lucía Romero', 'lucia.romero@example.com'],
        ['Carlos Navarro', 'carlos.navarro@example.com'],
        ['María Jiménez', 'maria.jimenez@example.com'],
        ['Javier Ortega', 'javier.ortega@example.com'],
        ['Elena Castro', 'elena.castro@example.com'],
        ['Pablo Herrera', 'pablo.herrera@example.com'],
        ['Carmen Molina', 'carmen.molina@example.com'],
        ['Diego Rubio', 'diego.rubio@example.com'],
        ['Laura Serrano', 'laura.serrano@example.com'],
        ['Álvaro Domínguez', 'alvaro.dominguez@example.com'],
        ['Sofía Vargas', 'sofia.vargas@example.com'],
        ['Andrés Iglesias', 'andres.iglesias@example.com'],
        ['Emma Thompson', 'emma.thompson@example.com'],
        ['Oliver Bennett', 'oliver.bennett@example.com'],
        ['Chloé Martin', 'chloe.martin@example.com'],
        ['Lukas Schneider', 'lukas.schneider@example.com'],
        ['Giulia Russo', 'giulia.russo@example.com'],
        ['Inês Costa', 'ines.costa@example.com'],
        ['Hugo Lefebvre', 'hugo.lefebvre@example.com'],
        ['Anna Kowalska', 'anna.kowalska@example.com'],
        ['Marta Gil', 'marta.gil@example.com'],
        ['Sergio Morales', 'sergio.morales@example.com'],
        ['Paula Delgado', 'paula.delgado@example.com'],
        ['Raúl Santos', 'raul.santos@example.com'],
    ];

    /**
     * One stay around today: check-in from four months ago to three months ahead, 1 to 10 nights, ordered 3 to 90 days
     * before arriving (never in the future).
     *
     * @return array{date: CarbonImmutable, check_in: CarbonImmutable, check_out: CarbonImmutable, status: string, notes: string}
     */
    public static function stay(?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        $checkIn = $now->startOfDay()->addDays(random_int(-120, 90))->setTime(14, 0);
        $checkOut = $checkIn->addDays(random_int(1, 10))->setTime(12, 0);

        $ordered = $checkIn->subDays(random_int(3, 90))->setTime(random_int(8, 22), random_int(0, 59));
        if ($ordered->greaterThan($now)) {
            $ordered = $now->subHours(random_int(1, 72));
        }

        return [
            'date' => $ordered,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'status' => self::status($checkIn, $checkOut, $now),
            'notes' => self::NOTES[array_rand(self::NOTES)],
        ];
    }

    /** The dashboard's three statuses: not arrived yet, staying, or gone. */
    public static function status(CarbonImmutable $checkIn, CarbonImmutable $checkOut, CarbonImmutable $now): string
    {
        if ($now->lessThan($checkIn)) {
            return 'checking_in';
        }

        return $now->greaterThanOrEqualTo($checkOut) ? 'checking_out' : 'in_progress';
    }
}
