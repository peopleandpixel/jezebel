<?php

namespace Jezebel\Infrastructure\Security;

use PDO;

class UserPreferenceService
{
    public function __construct(private PDO $db)
    {
    }

    public function setPreference(int $userId, string $key, mixed $value): void
    {
        $serialized = json_encode($value);
        
        $sql = "INSERT INTO user_preferences (user_id, pref_key, pref_value) 
                VALUES (?, ?, ?) 
                ON CONFLICT(user_id, pref_key) DO UPDATE SET pref_value = EXCLUDED.pref_value, updated_at = CURRENT_TIMESTAMP";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$userId, $key, $serialized]);
    }

    public function getPreference(int $userId, string $key, mixed $default = null): mixed
    {
        $stmt = $this->db->prepare("SELECT pref_value FROM user_preferences WHERE user_id = ? AND pref_key = ?");
        $stmt->execute([$userId, $key]);
        $value = $stmt->fetchColumn();

        if ($value === false) {
            return $default;
        }

        return json_decode($value, true);
    }
}
