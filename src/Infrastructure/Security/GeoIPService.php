<?php

namespace Jezebel\Infrastructure\Security;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use MaxMind\Db\Reader\InvalidDatabaseException;

class GeoIPService
{
    private ?Reader $reader = null;
    private ?string $dbPath = null;

    public function __construct(string $dbPath = null)
    {
        $this->dbPath = $dbPath ?? __DIR__ . '/../../../db/geoip/GeoLite2-City.mmdb';
        $this->initReader();
    }

    private function initReader(): void
    {
        if (file_exists($this->dbPath)) {
            try {
                $this->reader = new Reader($this->dbPath);
            } catch (InvalidDatabaseException) {
                $this->reader = null;
            }
        }
    }

    public function lookup(string $ip): ?array
    {
        if (!$this->reader) {
            // Try re-initializing if it wasn't available before (e.g. after update)
            $this->initReader();
        }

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
