<?php

declare(strict_types=1);

namespace App\GraphQL\Queries;

use App\Models\Event;
use Illuminate\Support\Facades\DB;

final readonly class EventStatsQuery
{
    public function earlyBirdAverage(null $_, array $args): array
    {
        $esemenyekSzama = Event::count();
        $atlagAr = $esemenyekSzama > 0
            ? round((float) Event::avg('early_bird_price'), 2)
            : 0.0;

        return [
            'atlag_ar' => $atlagAr,
            'esemenyek_szama' => $esemenyekSzama,
            'ertelmezes' => "A(z) {$esemenyekSzama} esemény alapján az átlagos early bird ár {$atlagAr} Ft.",
        ];
    }

    public function registrationsPerEventRaw(null $_, array $args): array
    {
        $minRegisztracio = max(0, (int) ($args['minRegisztracio'] ?? 0));

        $rows = DB::select(
            'SELECT e.id AS event_id, e.title AS title, COUNT(r.id) AS regisztracio_db
             FROM events e
             LEFT JOIN registrations r ON r.event_id = e.id AND r.deleted_at IS NULL
             GROUP BY e.id, e.title
             HAVING COUNT(r.id) >= ?
             ORDER BY regisztracio_db DESC, e.title ASC',
            [$minRegisztracio]
        );

        return array_map(static function ($row): array {
            $db = (int) $row->regisztracio_db;

            return [
                'event_id' => $row->event_id,
                'title' => $row->title,
                'regisztracio_db' => $db,
                'ertelmezes' => "Nyers SQL alapján a(z) '{$row->title}' eseményhez {$db} aktív regisztráció tartozik.",
            ];
        }, $rows);
    }
}