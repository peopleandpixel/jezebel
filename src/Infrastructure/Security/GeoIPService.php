<?php

namespace Jezebel\Infrastructure\Security;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use MaxMind\Db\Reader\InvalidDatabaseException;

class GeoIPService
{
    private ?Reader $reader = null;

    public function __construct(string $dbPath = null)
    {
        if ($dbPath === null) {
            $dbPath = __DIR__ . '/../../../db/geoip/GeoLite2-City.mmdb';
        }

        if (file_exists($dbPath)) {
            try {
                $this->reader = new Reader($dbPath);
            } catch (InvalidDatabaseException) {
                // Log error or handle gracefully
            }
        }
    }

    public function lookup(string $ip): ?array
    {
        if (!$this->reader) {
            return null;
        }

        try {
            $record = $this->reader->city($ip);
            return [
                'country_code' => $record->country->isoCode,
                'country_name' => $record->country->name,
                'city' => $record->city->name,
                'latitude' => $record->location->latitude,
                'longitude' => $record->location->longitude,
            ];
        } catch (AddressNotFoundException) {
            return null;
        } catch (\Exception) {
            return null;
        }
    }
}
