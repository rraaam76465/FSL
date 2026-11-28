<?php

/**
 * Client Identification Code (CIC) Generator
 * Generates unique CIC codes in format: VILLAGE-BBLLx-OOO
 * Example: A1-0101-001 (Addas I, Block 1, Lot 1, 1st owner)
 *          A1-0506A-001 (Addas I, Block 5, Lot 6-A, 1st owner)
 */
class CICGenerator
{
    private $db;

    public function __construct($database)
    {
        $this->db = $database;
    }

    /**
     * Generate new CIC for a customer.
     *
     * @param string $village_code  e.g. 'A1', 'VAP1'
     * @param int    $block         Block number (1-99)
     * @param int    $lot           Lot number (1-99)
     * @param string $lot_suffix    Optional letter suffix for apartment units ('A','B',…)
     * @return string  e.g. 'A1-0506A-001'
     */
    public function generateCIC($village_code, $block, $lot, $lot_suffix = '')
    {
        $lot_suffix = strtoupper(trim($lot_suffix));
        $this->validateInputs($village_code, $block, $lot, $lot_suffix);
        $this->checkNoActiveAccount($village_code, $block, $lot, $lot_suffix);
        $ordinal = $this->getNextOrdinal($village_code, $block, $lot, $lot_suffix);
        $cic = sprintf('%s-%02d%02d%s-%03d', $village_code, $block, $lot, $lot_suffix, $ordinal);

        if ($this->cicExists($cic)) {
            throw new Exception("Generated CIC already exists: {$cic}");
        }
        return $cic;
    }

    /**
     * Validate CIC format.
     */
    public function validateCICFormat($cic)
    {
        // VILLAGE-BBLLx-OOO  (suffix letter is optional)
        return preg_match('/^[A-Z0-9]{1,6}-\d{4}[A-Z]?-\d{3}$/', $cic);
    }

    /**
     * Parse CIC into components.
     */
    public function parseCIC($cic)
    {
        if (!$this->validateCICFormat($cic)) {
            throw new Exception("Invalid CIC format: {$cic}");
        }

        $parts      = explode('-', $cic);
        $village_code = $parts[0];
        $block_lot  = $parts[1];   // e.g. "0506A" or "0506"
        $ordinal    = intval($parts[2]);

        $block      = intval(substr($block_lot, 0, 2));
        $lot        = intval(substr($block_lot, 2, 2));
        $lot_suffix = strlen($block_lot) > 4 ? substr($block_lot, 4) : '';

        return [
            'village_code' => $village_code,
            'block'        => $block,
            'lot'          => $lot,
            'lot_suffix'   => $lot_suffix,
            'ordinal'      => $ordinal,
        ];
    }

    public function cicExists($cic)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM customers WHERE cic = ?");
        $stmt->execute([$cic]);
        return $stmt->fetchColumn() > 0;
    }

    public function getVillageCodes()
    {
        $stmt = $this->db->prepare("
            SELECT village_code, village_name, short_name
            FROM village_codes
            WHERE is_active = 1
            ORDER BY village_name
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getVillageName($village_code)
    {
        $stmt = $this->db->prepare("
            SELECT village_name
            FROM village_codes
            WHERE village_code = ? AND is_active = 1
        ");
        $stmt->execute([$village_code]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ? $result['village_name'] : null;
    }

    public function getVillageStats($village_code)
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) as total_customers,
                COUNT(DISTINCT CONCAT(block, '-', lot)) as total_locations,
                MAX(ordinal) as max_ordinal
            FROM customers
            WHERE village_code = ?
        ");
        $stmt->execute([$village_code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function validateInputs($village_code, $block, $lot, $lot_suffix = '')
    {
        if (!$this->getVillageName($village_code)) {
            throw new Exception("Invalid village code: {$village_code}");
        }
        if ($block < 1 || $block > 99) {
            throw new Exception("Block must be between 1 and 99, got: {$block}");
        }
        if ($lot < 1 || $lot > 99) {
            throw new Exception("Lot must be between 1 and 99, got: {$lot}");
        }
        if ($lot_suffix !== '' && !preg_match('/^[A-Z]$/', $lot_suffix)) {
            throw new Exception("Lot suffix must be a single letter (A-Z), got: {$lot_suffix}");
        }
    }

    private function checkNoActiveAccount($village_code, $block, $lot, $lot_suffix = '')
    {
        $stmt = $this->db->prepare("
            SELECT cic, connection_status
            FROM customers
            WHERE village_code = ? AND block = ? AND lot = ? AND lot_suffix = ?
              AND connection_status IN ('active', 'on_hold')
            LIMIT 1
        ");
        $stmt->execute([$village_code, $block, $lot, $lot_suffix]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $status = $existing['connection_status'] === 'on_hold' ? 'on hold' : 'active';
            throw new Exception(
                "Cannot create new account: {$existing['cic']} is still {$status} at this address. " .
                "The previous account must be set to Inactive before a new one can be registered."
            );
        }
    }

    private function getNextOrdinal($village_code, $block, $lot, $lot_suffix = '')
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("
                SELECT next_ordinal
                FROM cic_counters
                WHERE village_code = ? AND block = ? AND lot = ? AND lot_suffix = ?
                FOR UPDATE
            ");
            $stmt->execute([$village_code, $block, $lot, $lot_suffix]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($result) {
                $ordinal = $result['next_ordinal'];
                $stmt = $this->db->prepare("
                    UPDATE cic_counters
                    SET next_ordinal = next_ordinal + 1
                    WHERE village_code = ? AND block = ? AND lot = ? AND lot_suffix = ?
                ");
                $stmt->execute([$village_code, $block, $lot, $lot_suffix]);
            } else {
                $ordinal = 1;
                $stmt = $this->db->prepare("
                    INSERT INTO cic_counters (village_code, block, lot, lot_suffix, next_ordinal)
                    VALUES (?, ?, ?, ?, 2)
                ");
                $stmt->execute([$village_code, $block, $lot, $lot_suffix]);
            }

            $this->db->commit();
            return $ordinal;

        } catch (Exception $e) {
            $this->db->rollback();
            throw new Exception("Failed to get next ordinal: " . $e->getMessage());
        }
    }
}
