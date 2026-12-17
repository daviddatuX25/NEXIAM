<?php

declare(strict_types=1);

namespace App\Admission\Queries;

use App\Models\Foundation\Institution;
use App\Models\Foundation\Room;
use Illuminate\Support\Facades\Schema;

final class RegistrarHandInReminderQuery
{
    /**
     * @param  array<string, mixed>  $checklist
     * @return array{outstanding_items:list<string>,location:array{id:int,name:string,building_name:?string,floor_level:?string,directions:?string,coordinates_available:bool}|null,contact:array{phone:?string,email:?string}}|null
     */
    public function handle(array $checklist, ?int $institutionId = null): ?array
    {
        if (($checklist['status'] ?? null) !== 'current'
            || (array_key_exists('source', $checklist) && $checklist['source'] !== 'snapshot')
            || ! is_array($checklist['set'] ?? null)
            || (array_key_exists('is_current', $checklist['set']) && ! $checklist['set']['is_current'])
            || ! is_array($checklist['items'] ?? null)
            || $checklist['items'] === []) {
            return null;
        }

        $outstanding = array_values(array_map(
            static fn (array $item): string => (string) ($item['label'] ?? ''),
            array_filter(
                $checklist['items'],
                static fn (array $item): bool => (bool) ($item['is_mandatory'] ?? false)
                    && in_array($item['item_kind'] ?? null, ['document', 'container'], true)
                    && ($item['latest_status'] ?? null) !== 'verified'
                    && trim((string) ($item['label'] ?? '')) !== '',
            ),
        ));

        if ($outstanding === []) {
            return null;
        }

        $institution = $institutionId === null
            ? Institution::current()
            : Institution::query()->findOrFail($institutionId);
        $room = $institution->registrar_hand_in_room_id === null || ! $this->roomSchemaAvailable()
            ? null
            : Room::query()
                ->whereKey($institution->registrar_hand_in_room_id)
                ->where('institution_id', $institution->getKey())
                ->where('is_active', true)
                ->where('space_kind', 'service_point')
                ->first(['id', 'name', 'building_name', 'floor_level', 'directions_hint', 'latitude', 'longitude']);
        $validCoordinates = $room !== null
            && $room->latitude !== null
            && $room->longitude !== null
            && (float) $room->latitude >= -90 && (float) $room->latitude <= 90
            && (float) $room->longitude >= -180 && (float) $room->longitude <= 180;

        return [
            'outstanding_items' => $outstanding,
            'location' => $room === null ? null : [
                'id' => (int) $room->getKey(),
                'name' => (string) $room->name,
                'building_name' => $room->building_name,
                'floor_level' => $room->floor_level,
                'directions' => $room->directions_hint,
                'coordinates_available' => $validCoordinates,
            ],
            'contact' => [
                'phone' => $institution->contact_number,
                'email' => $institution->email,
            ],
        ];
    }

    private function roomSchemaAvailable(): bool
    {
        if (! Schema::hasTable('rooms')) {
            return false;
        }

        $roomColumns = Schema::getColumnListing('rooms');

        return array_diff([
            'institution_id',
            'name',
            'is_active',
            'space_kind',
            'building_name',
            'floor_level',
            'directions_hint',
            'latitude',
            'longitude',
        ], $roomColumns) === [];
    }
}
