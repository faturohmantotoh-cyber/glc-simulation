<?php
/**
 * GLC Model - Core Calculation Engine
 * Global Standard GLC Calculations
 */

namespace App\Models;

class GLCModel
{
    /**
     * Calculate Tact Time
     * @param float $availableTime Available time in minutes
     * @param float $demand Demand in units
     * @return float Tact time in minutes per unit
     */
    public function tactTime(float $availableTime, float $demand): float
    {
        if ($demand <= 0) return 0;
        return $availableTime / $demand;
    }

    /**
     * Calculate Capacity (Standard)
     * @param float $availableTime Available time in minutes
     * @param float $efficiency Efficiency factor (0-1)
     * @param float $cycleTime Cycle time in minutes per unit
     * @param int $stations Number of stations
     * @param float $oee Overall Equipment Effectiveness (0-1)
     * @return float Capacity in units
     */
    public function capacity(float $availableTime, float $efficiency, float $cycleTime, int $stations = 1, float $oee = 1): float
    {
        if ($cycleTime <= 0) return 0;
        return ($availableTime * $efficiency * $stations * $oee) / $cycleTime;
    }

    /**
     * Calculate Capacity (Stroke-based for Press Shop)
     * @param float $spm Strokes per minute
     * @param float $availableTime Available time in minutes
     * @param float $efficiency Efficiency factor (0-1)
     * @param float $oee Overall Equipment Effectiveness (0-1)
     * @param int $strokePerUnit Strokes per unit
     * @return float Capacity in units
     */
    public function capacityStroke(float $spm, float $availableTime, float $efficiency, float $oee, int $strokePerUnit = 1): float
    {
        if ($strokePerUnit <= 0) return 0;
        return ($spm * $availableTime * $efficiency * $oee) / $strokePerUnit;
    }

    /**
     * Calculate Loading
     * @param float $demand Demand in units
     * @param float $cycleTime Cycle time in minutes per unit
     * @param float $availableTime Available time in minutes
     * @return float Loading ratio
     */
    public function loading(float $demand, float $cycleTime, float $availableTime): float
    {
        if ($availableTime <= 0) return 0;
        return ($demand * $cycleTime) / $availableTime;
    }

    /**
     * Calculate GLC Ratio (Global Load Capacity Ratio)
     * @param float $demand Demand in units
     * @param float $capacity Capacity in units
     * @return float GLC ratio
     */
    public function glcRatio(float $demand, float $capacity): float
    {
        if ($capacity <= 0) return 0;
        return $demand / $capacity;
    }

    /**
     * Multi-month capacity calculation
     * @param float $availableTime Monthly available time in minutes
     * @param float $efficiency Efficiency factor (0-1)
     * @param float $cycleTime Cycle time in minutes per unit
     * @param int $stations Number of stations
     * @param float $oee Overall Equipment Effectiveness (0-1)
     * @param int $durationMonths Duration in months
     * @return float Total capacity over duration
     */
    public function multiMonthCapacity(float $availableTime, float $efficiency, float $cycleTime, int $stations = 1, float $oee = 1, int $durationMonths = 1): float
    {
        $monthlyCapacity = $this->capacity($availableTime, $efficiency, $cycleTime, $stations, $oee);
        return $monthlyCapacity * $durationMonths;
    }

    /**
     * Multi-month capacity calculation (Stroke-based)
     * @param float $spm Strokes per minute
     * @param float $availableTime Monthly available time in minutes
     * @param float $efficiency Efficiency factor (0-1)
     * @param float $oee Overall Equipment Effectiveness (0-1)
     * @param int $strokePerUnit Strokes per unit
     * @param int $durationMonths Duration in months
     * @return float Total capacity over duration
     */
    public function multiMonthCapacityStroke(float $spm, float $availableTime, float $efficiency, float $oee, int $strokePerUnit = 1, int $durationMonths = 1): float
    {
        $monthlyCapacity = $this->capacityStroke($spm, $availableTime, $efficiency, $oee, $strokePerUnit);
        return $monthlyCapacity * $durationMonths;
    }

    /**
     * Multi-month demand calculation
     * @param float $monthlyDemand Monthly demand in units
     * @param int $durationMonths Duration in months
     * @return float Total demand over duration
     */
    public function multiMonthDemand(float $monthlyDemand, int $durationMonths = 1): float
    {
        return $monthlyDemand * $durationMonths;
    }

    /**
     * Determine capacity status
     * @param float $glcRatio GLC ratio
     * @return string Status: 'Capacity OK', 'Under Capacity', or 'Over Capacity'
     */
    public function getStatus(float $glcRatio): string
    {
        if ($glcRatio < 0.8) return 'Under Capacity';
        if ($glcRatio > 1) return 'Over Capacity';
        return 'Capacity OK';
    }
}
