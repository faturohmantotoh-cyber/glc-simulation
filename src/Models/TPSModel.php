<?php
/**
 * TPS Model - Toyota Production System Calculations
 * Global Standard TPS/Lean Manufacturing Metrics
 */

namespace App\Models;

class TPSModel
{
    // 7 Muda (Wastes) Analysis
    public function analyzeWaste(float $overproduction, float $waiting, float $transportation, 
                                  float $overprocessing, float $inventory, float $motion, float $defects): array
    {
        $totalWaste = $overproduction + $waiting + $transportation + $overprocessing + $inventory + $motion + $defects;
        $wastes = [
            'Overproduction' => $overproduction,
            'Waiting' => $waiting,
            'Transportation' => $transportation,
            'Overprocessing' => $overprocessing,
            'Inventory' => $inventory,
            'Motion' => $motion,
            'Defects' => $defects
        ];
        
        $wastePercentage = [];
        foreach ($wastes as $name => $value) {
            $wastePercentage[$name] = $totalWaste > 0 ? ($value / $totalWaste) * 100 : 0;
        }
        
        return [
            'total_waste' => $totalWaste,
            'waste_breakdown' => $wastePercentage,
            'waste_values' => $wastes
        ];
    }

    // JIT Metrics
    public function leadTime(float $processingTime, float $waitingTime, float $transportTime): float
    {
        return $processingTime + $waitingTime + $transportTime;
    }

    public function kanbanCalculation(float $dailyDemand, float $containerSize, float $safetyStock, float $leadTimeDays): int
    {
        $kanbanQuantity = ($dailyDemand * $leadTimeDays + $safetyStock) / $containerSize;
        return (int) ceil($kanbanQuantity);
    }

    public function inventoryTurnover(float $costOfGoodsSold, float $averageInventory): float
    {
        return $averageInventory > 0 ? $costOfGoodsSold / $averageInventory : 0;
    }

    // Jidoka (Quality) Metrics
    public function firstPassYield(float $totalUnits, float $goodUnits): float
    {
        return $totalUnits > 0 ? ($goodUnits / $totalUnits) * 100 : 0;
    }

    public function defectRate(float $totalUnits, float $defectiveUnits): float
    {
        return $totalUnits > 0 ? ($defectiveUnits / $totalUnits) * 100 : 0;
    }

    public function andonStatus(float $qualityScore, float $efficiencyScore): string
    {
        $overallScore = ($qualityScore + $efficiencyScore) / 2;
        if ($overallScore >= 0.9) return 'GREEN - Running Smoothly';
        if ($overallScore >= 0.7) return 'YELLOW - Attention Required';
        return 'RED - Stop Production';
    }

    // Kaizen Metrics
    public function improvementRate(float $currentValue, float $previousValue): float
    {
        if ($previousValue == 0) return 0;
        return (($currentValue - $previousValue) / $previousValue) * 100;
    }

    public function suggestionParticipation(float $totalSuggestions, float $totalEmployees): float
    {
        return $totalEmployees > 0 ? ($totalSuggestions / $totalEmployees) * 100 : 0;
    }

    // Standardized Work Metrics
    public function workCombinationTable(array $taskTimes): array
    {
        $totalCycleTime = array_sum($taskTimes);
        $valueAddedTime = 0;
        foreach ($taskTimes as $task) {
            if ($task > 0) $valueAddedTime += $task;
        }
        return [
            'total_cycle_time' => $totalCycleTime,
            'value_added_time' => $valueAddedTime,
            'efficiency' => $totalCycleTime > 0 ? ($valueAddedTime / $totalCycleTime) * 100 : 0
        ];
    }

    // Visual Management - 5S Audit
    public function calculate5SScore(int $sort, int $setInOrder, int $shine, int $standardize, int $sustain): float
    {
        $total = $sort + $setInOrder + $shine + $standardize + $sustain;
        $maxScore = 25; // 5 points max per S
        return ($total / $maxScore) * 100;
    }

    // Heijunka (Production Leveling)
    public function productionLevelingIndex(float $dailyDemand, float $standardDeviation): float
    {
        if ($dailyDemand == 0) return 0;
        $coefficientOfVariation = ($standardDeviation / $dailyDemand) * 100;
        return $coefficientOfVariation;
    }

    // Additional TPS Metrics
    public function smedImprovement(float $currentChangeover, float $targetChangeover): float
    {
        if ($currentChangeover == 0) return 0;
        $reduction = (($currentChangeover - $targetChangeover) / $currentChangeover) * 100;
        return $reduction;
    }

    public function valueAddedRatio(float $valueAddedTime, float $totalLeadTime): float
    {
        return $totalLeadTime > 0 ? ($valueAddedTime / $totalLeadTime) * 100 : 0;
    }

    // Root Cause Analysis - 5 Whys
    public function fiveWhysAnalysis(string $problem, array $whys): array
    {
        return [
            'problem' => $problem,
            'whys' => $whys,
            'root_cause' => end($whys),
            'depth' => count($whys)
        ];
    }

    // Fishbone (Ishikawa) Diagram Categories
    public function fishboneCategories(): array
    {
        return [
            'Man' => 'People-related causes',
            'Machine' => 'Equipment-related causes',
            'Material' => 'Raw material causes',
            'Method' => 'Process-related causes',
            'Environment' => 'Environmental factors',
            'Measurement' => 'Measurement and data issues'
        ];
    }

    public function analyzeFishbone(array $causes): array
    {
        $analysis = [];
        $categories = $this->fishboneCategories();
        foreach ($categories as $category => $description) {
            if (isset($causes[$category]) && !empty($causes[$category])) {
                $analysis[$category] = [
                    'description' => $description,
                    'causes' => $causes[$category],
                    'count' => count($causes[$category])
                ];
            }
        }
        return $analysis;
    }

    // TPS Maturity Assessment
    public function calculateTPSMaturity(array $metrics, array $benchmarks): array
    {
        $score = 0;
        $maxScore = 0;
        $categories = [];

        // OEE Score (0-20 points)
        if (isset($metrics['oee'])) {
            $maxScore += 20;
            $oee = $metrics['oee'];
            if ($oee >= $benchmarks['oee_world_class'] / 100) $score += 20;
            elseif ($oee >= $benchmarks['oee_good'] / 100) $score += 15;
            elseif ($oee >= 0.50) $score += 10;
            else $score += 5;
            $categories['OEE'] = $oee >= $benchmarks['oee_world_class'] / 100 ? 'World-Class' : 
                               ($oee >= $benchmarks['oee_good'] / 100 ? 'Good' : 'Needs Improvement');
        }

        // First Pass Yield (0-15 points)
        if (isset($metrics['first_pass_yield'])) {
            $maxScore += 15;
            $fpy = $metrics['first_pass_yield'];
            if ($fpy >= $benchmarks['fpy_world_class']) $score += 15;
            elseif ($fpy >= $benchmarks['fpy_good']) $score += 10;
            elseif ($fpy >= 90) $score += 5;
            $categories['First Pass Yield'] = $fpy >= $benchmarks['fpy_world_class'] ? 'World-Class' : 
                                             ($fpy >= $benchmarks['fpy_good'] ? 'Good' : 'Needs Improvement');
        }

        // 5S Score (0-15 points)
        if (isset($metrics['5s_score'])) {
            $maxScore += 15;
            $fiveS = $metrics['5s_score'];
            if ($fiveS >= $benchmarks['5s_world_class']) $score += 15;
            elseif ($fiveS >= $benchmarks['5s_good']) $score += 10;
            elseif ($fiveS >= 70) $score += 5;
            $categories['5S Implementation'] = $fiveS >= $benchmarks['5s_world_class'] ? 'World-Class' : 
                                              ($fiveS >= $benchmarks['5s_good'] ? 'Good' : 'Needs Improvement');
        }

        // Inventory Turnover (0-10 points)
        if (isset($metrics['inventory_turnover'])) {
            $maxScore += 10;
            $turnover = $metrics['inventory_turnover'];
            if ($turnover >= $benchmarks['inventory_turns_world_class']) $score += 10;
            elseif ($turnover >= $benchmarks['inventory_turns_good']) $score += 7;
            elseif ($turnover >= 4) $score += 4;
            $categories['Inventory Management'] = $turnover >= $benchmarks['inventory_turns_world_class'] ? 'World-Class' : 
                                                  ($turnover >= $benchmarks['inventory_turns_good'] ? 'Good' : 'Needs Improvement');
        }

        // Lead Time (0-10 points)
        if (isset($metrics['lead_time'])) {
            $maxScore += 10;
            $leadTime = $metrics['lead_time'];
            if ($leadTime <= $benchmarks['lead_time_world_class']) $score += 10;
            elseif ($leadTime <= $benchmarks['lead_time_good']) $score += 7;
            elseif ($leadTime <= 2880) $score += 4;
            $categories['Lead Time'] = $leadTime <= $benchmarks['lead_time_world_class'] ? 'World-Class' : 
                                       ($leadTime <= $benchmarks['lead_time_good'] ? 'Good' : 'Needs Improvement');
        }

        // SMED Improvement (0-10 points)
        if (isset($metrics['smed_improvement'])) {
            $maxScore += 10;
            $smed = $metrics['smed_improvement'];
            if ($smed >= 80) $score += 10;
            elseif ($smed >= 50) $score += 7;
            elseif ($smed >= 30) $score += 4;
            $categories['SMED'] = $smed >= 80 ? 'World-Class' : ($smed >= 50 ? 'Good' : 'Needs Improvement');
        }

        // Kaizen Participation (0-10 points)
        if (isset($metrics['suggestion_participation'])) {
            $maxScore += 10;
            $kaizen = $metrics['suggestion_participation'];
            if ($kaizen >= $benchmarks['suggestion_participation_world_class']) $score += 10;
            elseif ($kaizen >= $benchmarks['suggestion_participation_good']) $score += 7;
            elseif ($kaizen >= 30) $score += 4;
            $categories['Kaizen Culture'] = $kaizen >= $benchmarks['suggestion_participation_world_class'] ? 'World-Class' : 
                                             ($kaizen >= $benchmarks['suggestion_participation_good'] ? 'Good' : 'Needs Improvement');
        }

        // Value Added Ratio (0-10 points)
        if (isset($metrics['value_added_ratio'])) {
            $maxScore += 10;
            $var = $metrics['value_added_ratio'];
            if ($var >= 20) $score += 10;
            elseif ($var >= 10) $score += 7;
            elseif ($var >= 5) $score += 4;
            $categories['Value Stream'] = $var >= 20 ? 'World-Class' : ($var >= 10 ? 'Good' : 'Needs Improvement');
        }

        $overallScore = $maxScore > 0 ? ($score / $maxScore) * 100 : 0;

        $maturityLevel = 'Beginner';
        if ($overallScore >= 90) $maturityLevel = 'World-Class';
        elseif ($overallScore >= 75) $maturityLevel = 'Advanced';
        elseif ($overallScore >= 60) $maturityLevel = 'Intermediate';
        elseif ($overallScore >= 40) $maturityLevel = 'Developing';

        return [
            'overall_score' => $overallScore,
            'maturity_level' => $maturityLevel,
            'categories' => $categories,
            'recommendations' => $this->getTPSRecommendations($categories)
        ];
    }

    private function getTPSRecommendations(array $categories): array
    {
        $recommendations = [];
        foreach ($categories as $category => $status) {
            if ($status == 'Needs Improvement') {
                switch ($category) {
                    case 'OEE':
                        $recommendations[] = 'Focus on equipment availability, performance, and quality to improve OEE';
                        break;
                    case 'First Pass Yield':
                        $recommendations[] = 'Implement Jidoka (quality at source) to reduce defects';
                        break;
                    case '5S Implementation':
                        $recommendations[] = 'Strengthen 5S program with management commitment and regular audits';
                        break;
                    case 'Inventory Management':
                        $recommendations[] = 'Implement Just-in-Time system to reduce inventory levels';
                        break;
                    case 'Lead Time':
                        $recommendations[] = 'Apply value stream mapping to identify and eliminate non-value-added activities';
                        break;
                    case 'SMED':
                        $recommendations[] = 'Implement Single-Minute Exchange of Die techniques';
                        break;
                    case 'Kaizen Culture':
                        $recommendations[] = 'Encourage employee suggestion system and continuous improvement mindset';
                        break;
                    case 'Value Stream':
                        $recommendations[] = 'Focus on increasing value-added percentage through process optimization';
                        break;
                }
            }
        }
        return $recommendations;
    }
}
