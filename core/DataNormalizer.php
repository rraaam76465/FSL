<?php
/**
 * Data Normalization Utility
 * Ensures consistent text formatting across the application
 */
class DataNormalizer 
{
    /**
     * Normalize person names (capitalize each word, handle special particles)
     */
    public static function normalizeName($name) {
        if (empty($name)) return $name;
        
        $normalized = ucwords(strtolower(trim($name)));
        
        // Handle special name particles (should be lowercase)
        $normalized = str_replace([
            ' De ', ' Del ', ' Dela ', ' Las ', ' Los ', 
            ' San ', ' Santa ', ' Von ', ' Van ', ' Da ', ' Di '
        ], [
            ' de ', ' del ', ' dela ', ' las ', ' los ', 
            ' san ', ' santa ', ' von ', ' van ', ' da ', ' di '
        ], $normalized);
        
        return $normalized;
    }
    
    /**
     * Normalize codes (uppercase, trim)
     */
    public static function normalizeCode($code) {
        if (empty($code)) return $code;
        return strtoupper(trim($code));
    }
    
    /**
     * Normalize village names (proper case with Roman numerals)
     */
    public static function normalizeVillageName($name) {
        if (empty($name)) return $name;
        
        // Start with proper case
        $normalized = ucwords(strtolower(trim($name)));
        
        // Fix Roman numerals
        $normalized = preg_replace('/\bIi\b/', 'II', $normalized);
        $normalized = preg_replace('/\bIii\b/', 'III', $normalized);
        $normalized = preg_replace('/\bIv\b/', 'IV', $normalized);
        $normalized = preg_replace('/\bVi\b/', 'VI', $normalized);
        $normalized = preg_replace('/\bVii\b/', 'VII', $normalized);
        $normalized = preg_replace('/\bViii\b/', 'VIII', $normalized);
        $normalized = preg_replace('/\bIx\b/', 'IX', $normalized);
        $normalized = preg_replace('/\bXi\b/', 'XI', $normalized);
        
        // Fix single letters after hyphens (like II-C)
        $normalized = preg_replace_callback('/-([a-z])\b/', function($matches) {
            return '-' . strtoupper($matches[1]);
        }, $normalized);
        
        // Fix abbreviations
        $normalized = str_replace('Bldg.', 'BLDG.', $normalized);
        
        return $normalized;
    }
    
    /**
     * Normalize customer data array
     */
    public static function normalizeCustomerData($data) {
        $normalized = $data;
        
        // Normalize names
        if (isset($data['firstname'])) {
            $normalized['firstname'] = self::normalizeName($data['firstname']);
        }
        if (isset($data['lastname'])) {
            $normalized['lastname'] = self::normalizeName($data['lastname']);
        }
        if (isset($data['middlename'])) {
            $normalized['middlename'] = self::normalizeName($data['middlename']);
        }
        if (isset($data['signed_by'])) {
            $normalized['signed_by'] = self::normalizeName($data['signed_by']);
        }
        if (isset($data['contract_signed_by'])) {
            $normalized['contract_signed_by'] = self::normalizeName($data['contract_signed_by']);
        }
        if (isset($data['test_technician'])) {
            $normalized['test_technician'] = self::normalizeName($data['test_technician']);
        }
        
        // Normalize codes
        if (isset($data['village_code'])) {
            $normalized['village_code'] = self::normalizeCode($data['village_code']);
        }
        if (isset($data['rate_class'])) {
            $normalized['rate_class'] = self::normalizeCode($data['rate_class']);
        }
        if (isset($data['contract_status'])) {
            $normalized['contract_status'] = self::normalizeCode($data['contract_status']);
        }
        if (isset($data['meter_location'])) {
            $normalized['meter_location'] = self::normalizeCode($data['meter_location']);
        }
        if (isset($data['meter_size'])) {
            $normalized['meter_size'] = self::normalizeCode($data['meter_size']);
        }
        
        return $normalized;
    }
    
    /**
     * Normalize village data array
     */
    public static function normalizeVillageData($data) {
        $normalized = $data;
        
        if (isset($data['village_code'])) {
            $normalized['village_code'] = self::normalizeCode($data['village_code']);
        }
        if (isset($data['village_name'])) {
            $normalized['village_name'] = self::normalizeVillageName($data['village_name']);
        }
        if (isset($data['short_name'])) {
            $normalized['short_name'] = self::normalizeVillageName($data['short_name']);
        }
        
        return $normalized;
    }
}
?>