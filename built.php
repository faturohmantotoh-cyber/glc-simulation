<?php
// Data Storage Manager for Multi-Plant, Multi-Month, Multi-Year Simulation
class DataStorageManager {
    private $dataDir;
    private $plantsFile;
    private $simulationDataFile;

    public function __construct() {
        $this->dataDir = __DIR__ . '/data';
        $this->plantsFile = $this->dataDir . '/plants.json';
        $this->simulationDataFile = $this->dataDir . '/simulations.json';

        try {
            // Create data directory if it doesn't exist
            if (!file_exists($this->dataDir)) {
                if (!mkdir($this->dataDir, 0755, true)) {
                    throw new Exception("Failed to create data directory");
                }
            }

            // Initialize plants file if it doesn't exist
            if (!file_exists($this->plantsFile)) {
                $this->initializePlants();
            }

            // Initialize simulations file if it doesn't exist
            if (!file_exists($this->simulationDataFile)) {
                if (file_put_contents($this->simulationDataFile, json_encode([])) === false) {
                    throw new Exception("Failed to initialize simulations file");
                }
            }
        } catch (Exception $e) {
            error_log("DataStorageManager initialization error: " . $e->getMessage());
        }
    }

    private function initializePlants() {
        $defaultPlants = [
            'Plant A - Assembly',
            'Plant B - Paint Shop',
            'Plant C - Welding',
            'Plant D - Press Shop',
            'Plant E - Engine Assembly'
        ];
        file_put_contents($this->plantsFile, json_encode($defaultPlants));
    }

    public function getPlants() {
        return json_decode(file_get_contents($this->plantsFile), true);
    }

    public function addPlant($plantName) {
        $plants = $this->getPlants();
        if (!in_array($plantName, $plants)) {
            $plants[] = $plantName;
            file_put_contents($this->plantsFile, json_encode($plants));
            return true;
        }
        return false;
    }

    public function saveSimulation($data) {
        $simulations = $this->getAllSimulations();
        $simulationId = uniqid('sim_', true);

        $simulationRecord = [
            'id' => $simulationId,
            'timestamp' => date('Y-m-d H:i:s'),
            'plant' => $data['plant'],
            'year' => $data['year'],
            'month' => $data['month'],
            'simulation_type' => $data['type'],
            'parameters' => $data,
            'results' => $data['results']
        ];

        $simulations[] = $simulationRecord;
        file_put_contents($this->simulationDataFile, json_encode($simulations));
        return $simulationId;
    }

    public function getAllSimulations() {
        return json_decode(file_get_contents($this->simulationDataFile), true);
    }

    public function getSimulationsByFilter($filters = []) {
        $simulations = $this->getAllSimulations();
        $filtered = [];

        foreach ($simulations as $sim) {
            $match = true;

            if (!empty($filters['plant']) && $sim['plant'] !== $filters['plant']) {
                $match = false;
            }
            if (!empty($filters['year']) && $sim['year'] != $filters['year']) {
                $match = false;
            }
            if (!empty($filters['month']) && $sim['month'] != $filters['month']) {
                $match = false;
            }
            if (!empty($filters['type']) && $sim['simulation_type'] !== $filters['type']) {
                $match = false;
            }

            if ($match) {
                $filtered[] = $sim;
            }
        }

        return $filtered;
    }

    public function getSimulationById($id) {
        $simulations = $this->getAllSimulations();
        foreach ($simulations as $sim) {
            if ($sim['id'] === $id) {
                return $sim;
            }
        }
        return null;
    }

    public function deleteSimulation($id) {
        $simulations = $this->getAllSimulations();
        $filtered = array_filter($simulations, function($sim) use ($id) {
            return $sim['id'] !== $id;
        });
        file_put_contents($this->simulationDataFile, json_encode(array_values($filtered)));
    }

    public function getAggregatedData($filters = []) {
        $simulations = $this->getSimulationsByFilter($filters);
        $aggregated = [];

        foreach ($simulations as $sim) {
            $key = $sim['plant'];
            if (!isset($aggregated[$key])) {
                $aggregated[$key] = [
                    'plant' => $sim['plant'],
                    'total_simulations' => 0,
                    'avg_capacity' => 0,
                    'avg_demand' => 0,
                    'avg_glc_ratio' => 0,
                    'avg_efficiency' => 0,
                    'avg_oee' => 0
                ];
            }

            $aggregated[$key]['total_simulations']++;
            $aggregated[$key]['avg_capacity'] += $sim['results']['capacity'] ?? 0;
            $aggregated[$key]['avg_demand'] += $sim['results']['demand'] ?? 0;
            $aggregated[$key]['avg_glc_ratio'] += $sim['results']['glc_ratio'] ?? 0;
            $aggregated[$key]['avg_efficiency'] += $sim['parameters']['efficiency'] ?? 0;
            $aggregated[$key]['avg_oee'] += $sim['parameters']['oee'] ?? 0;
        }

        // Calculate averages
        foreach ($aggregated as $key => $data) {
            if ($data['total_simulations'] > 0) {
                $aggregated[$key]['avg_capacity'] /= $data['total_simulations'];
                $aggregated[$key]['avg_demand'] /= $data['total_simulations'];
                $aggregated[$key]['avg_glc_ratio'] /= $data['total_simulations'];
                $aggregated[$key]['avg_efficiency'] /= $data['total_simulations'];
                $aggregated[$key]['avg_oee'] /= $data['total_simulations'];
            }
        }

        return array_values($aggregated);
    }
}

class GLCModel {
    public function tactTime($availableTime, $demand) { return $availableTime / $demand; }
    public function capacity($availableTime, $efficiency, $cycleTime, $stations=1, $oee=1) {
        return ($availableTime * $efficiency * $stations * $oee) / $cycleTime;
    }
    public function capacityStroke($spm,$availableTime,$efficiency,$oee,$strokePerUnit=1){
        return ($spm * $availableTime * $efficiency * $oee) / $strokePerUnit;
    }
    public function loading($demand, $cycleTime, $availableTime) {
        return ($demand * $cycleTime) / $availableTime;
    }
    public function glcRatio($demand, $capacity) { return $demand / $capacity; }
    
    // Multi-month calculation
    public function multiMonthCapacity($availableTime, $efficiency, $cycleTime, $stations=1, $oee=1, $durationMonths=1) {
        $monthlyCapacity = $this->capacity($availableTime, $efficiency, $cycleTime, $stations, $oee);
        return $monthlyCapacity * $durationMonths;
    }
    
    public function multiMonthCapacityStroke($spm,$availableTime,$efficiency,$oee,$strokePerUnit=1,$durationMonths=1){
        $monthlyCapacity = $this->capacityStroke($spm,$availableTime,$efficiency,$oee,$strokePerUnit);
        return $monthlyCapacity * $durationMonths;
    }
    
    public function multiMonthDemand($monthlyDemand, $durationMonths=1) {
        return $monthlyDemand * $durationMonths;
    }
}

class TPSModel {
    // 7 Muda (Wastes) Analysis
    public function analyzeWaste($overproduction, $waiting, $transportation, $overprocessing, $inventory, $motion, $defects) {
        $totalWaste = $overproduction + $waiting + $transportation + $overprocessing + $inventory + $motion + $defects;
        $wastePercentage = [];
        $wastes = [
            'Overproduction' => $overproduction,
            'Waiting' => $waiting, 
            'Transportation' => $transportation,
            'Overprocessing' => $overprocessing,
            'Inventory' => $inventory,
            'Motion' => $motion,
            'Defects' => $defects
        ];
        foreach($wastes as $name => $value) {
            $wastePercentage[$name] = $totalWaste > 0 ? ($value / $totalWaste) * 100 : 0;
        }
        return ['total_waste' => $totalWaste, 'waste_breakdown' => $wastePercentage, 'waste_values' => $wastes];
    }
    
    // JIT Metrics
    public function leadTime($processingTime, $waitingTime, $transportTime) {
        return $processingTime + $waitingTime + $transportTime;
    }
    public function kanbanCalculation($dailyDemand, $containerSize, $safetyStock, $leadTimeDays) {
        $kanbanQuantity = ($dailyDemand * $leadTimeDays + $safetyStock) / $containerSize;
        return ceil($kanbanQuantity);
    }
    public function inventoryTurnover($costOfGoodsSold, $averageInventory) {
        return $averageInventory > 0 ? $costOfGoodsSold / $averageInventory : 0;
    }
    
    // Jidoka (Quality) Metrics
    public function firstPassYield($totalUnits, $goodUnits) {
        return $totalUnits > 0 ? ($goodUnits / $totalUnits) * 100 : 0;
    }
    public function defectRate($totalUnits, $defectiveUnits) {
        return $totalUnits > 0 ? ($defectiveUnits / $totalUnits) * 100 : 0;
    }
    public function andonStatus($qualityScore, $efficiencyScore) {
        $overallScore = ($qualityScore + $efficiencyScore) / 2;
        if($overallScore >= 0.9) return 'GREEN - Running Smoothly';
        elseif($overallScore >= 0.7) return 'YELLOW - Attention Required';
        else return 'RED - Stop Production';
    }
    
    // Kaizen Metrics
    public function improvementRate($currentValue, $previousValue) {
        if($previousValue == 0) return 0;
        return (($currentValue - $previousValue) / $previousValue) * 100;
    }
    public function suggestionParticipation($totalSuggestions, $totalEmployees) {
        return $totalEmployees > 0 ? ($totalSuggestions / $totalEmployees) * 100 : 0;
    }
    
    // Standardized Work Metrics
    public function workCombinationTable($taskTimes) {
        $totalCycleTime = array_sum($taskTimes);
        $valueAddedTime = 0;
        foreach($taskTimes as $task) {
            if($task > 0) $valueAddedTime += $task;
        }
        return ['total_cycle_time' => $totalCycleTime, 'value_added_time' => $valueAddedTime, 'efficiency' => $totalCycleTime > 0 ? ($valueAddedTime / $totalCycleTime) * 100 : 0];
    }
    
    // Visual Management - 5S Audit
    public function calculate5SScore($sort, $setInOrder, $shine, $standardize, $sustain) {
        $total = $sort + $setInOrder + $shine + $standardize + $sustain;
        $maxScore = 25; // 5 points max per S
        return ($total / $maxScore) * 100;
    }
    
    // Heijunka (Production Leveling)
    public function productionLevelingIndex($dailyDemand, $standardDeviation) {
        if($dailyDemand == 0) return 0;
        $coefficientOfVariation = ($standardDeviation / $dailyDemand) * 100;
        return $coefficientOfVariation;
    }
    
    // Additional TPS Metrics
    public function smedImprovement($currentChangeover, $targetChangeover) {
        if($currentChangeover == 0) return 0;
        $reduction = (($currentChangeover - $targetChangeover) / $currentChangeover) * 100;
        return $reduction;
    }
    public function valueAddedRatio($valueAddedTime, $totalLeadTime) {
        return $totalLeadTime > 0 ? ($valueAddedTime / $totalLeadTime) * 100 : 0;
    }
    
    // Root Cause Analysis - 5 Whys
    public function fiveWhysAnalysis($problem, $whys) {
        $analysis = [
            'problem' => $problem,
            'whys' => $whys,
            'root_cause' => end($whys),
            'depth' => count($whys)
        ];
        return $analysis;
    }
    
    // Fishbone (Ishikawa) Diagram Categories
    public function fishboneCategories() {
        return [
            'Man' => 'People-related causes',
            'Machine' => 'Equipment-related causes', 
            'Material' => 'Raw material causes',
            'Method' => 'Process-related causes',
            'Environment' => 'Environmental factors',
            'Measurement' => 'Measurement and data issues'
        ];
    }
    
    public function analyzeFishbone($causes) {
        $analysis = [];
        $categories = $this->fishboneCategories();
        foreach($categories as $category => $description) {
            if(isset($causes[$category]) && !empty($causes[$category])) {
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
    public function calculateTPSMaturity($metrics) {
        $score = 0;
        $maxScore = 0;
        $categories = [];
        
        // OEE Score (0-20 points)
        if(isset($metrics['oee'])) {
            $maxScore += 20;
            $oee = $metrics['oee'];
            if($oee >= 0.85) $score += 20;
            elseif($oee >= 0.70) $score += 15;
            elseif($oee >= 0.50) $score += 10;
            else $score += 5;
            $categories['OEE'] = $oee >= 0.85 ? 'World-Class' : ($oee >= 0.70 ? 'Good' : 'Needs Improvement');
        }
        
        // First Pass Yield (0-15 points)
        if(isset($metrics['first_pass_yield'])) {
            $maxScore += 15;
            $fpy = $metrics['first_pass_yield'];
            if($fpy >= 99) $score += 15;
            elseif($fpy >= 95) $score += 10;
            elseif($fpy >= 90) $score += 5;
            $categories['First Pass Yield'] = $fpy >= 99 ? 'World-Class' : ($fpy >= 95 ? 'Good' : 'Needs Improvement');
        }
        
        // 5S Score (0-15 points)
        if(isset($metrics['5s_score'])) {
            $maxScore += 15;
            $fiveS = $metrics['5s_score'];
            if($fiveS >= 90) $score += 15;
            elseif($fiveS >= 80) $score += 10;
            elseif($fiveS >= 70) $score += 5;
            $categories['5S Implementation'] = $fiveS >= 90 ? 'World-Class' : ($fiveS >= 80 ? 'Good' : 'Needs Improvement');
        }
        
        // Inventory Turnover (0-10 points)
        if(isset($metrics['inventory_turnover'])) {
            $maxScore += 10;
            $turnover = $metrics['inventory_turnover'];
            if($turnover >= 12) $score += 10;
            elseif($turnover >= 8) $score += 7;
            elseif($turnover >= 4) $score += 4;
            $categories['Inventory Management'] = $turnover >= 12 ? 'World-Class' : ($turnover >= 8 ? 'Good' : 'Needs Improvement');
        }
        
        // Lead Time (0-10 points)
        if(isset($metrics['lead_time'])) {
            $maxScore += 10;
            $leadTime = $metrics['lead_time'];
            if($leadTime <= 480) $score += 10; // <= 1 week in minutes
            elseif($leadTime <= 1440) $score += 7; // <= 3 days
            elseif($leadTime <= 2880) $score += 4; // <= 1 week
            $categories['Lead Time'] = $leadTime <= 480 ? 'World-Class' : ($leadTime <= 1440 ? 'Good' : 'Needs Improvement');
        }
        
        // SMED Improvement (0-10 points)
        if(isset($metrics['smed_improvement'])) {
            $maxScore += 10;
            $smed = $metrics['smed_improvement'];
            if($smed >= 80) $score += 10;
            elseif($smed >= 50) $score += 7;
            elseif($smed >= 30) $score += 4;
            $categories['SMED'] = $smed >= 80 ? 'World-Class' : ($smed >= 50 ? 'Good' : 'Needs Improvement');
        }
        
        // Kaizen Participation (0-10 points)
        if(isset($metrics['suggestion_participation'])) {
            $maxScore += 10;
            $kaizen = $metrics['suggestion_participation'];
            if($kaizen >= 70) $score += 10;
            elseif($kaizen >= 50) $score += 7;
            elseif($kaizen >= 30) $score += 4;
            $categories['Kaizen Culture'] = $kaizen >= 70 ? 'World-Class' : ($kaizen >= 50 ? 'Good' : 'Needs Improvement');
        }
        
        // Value Added Ratio (0-10 points)
        if(isset($metrics['value_added_ratio'])) {
            $maxScore += 10;
            $var = $metrics['value_added_ratio'];
            if($var >= 20) $score += 10;
            elseif($var >= 10) $score += 7;
            elseif($var >= 5) $score += 4;
            $categories['Value Stream'] = $var >= 20 ? 'World-Class' : ($var >= 10 ? 'Good' : 'Needs Improvement');
        }
        
        $overallScore = $maxScore > 0 ? ($score / $maxScore) * 100 : 0;
        
        $maturityLevel = 'Beginner';
        if($overallScore >= 90) $maturityLevel = 'World-Class';
        elseif($overallScore >= 75) $maturityLevel = 'Advanced';
        elseif($overallScore >= 60) $maturityLevel = 'Intermediate';
        elseif($overallScore >= 40) $maturityLevel = 'Developing';
        
        return [
            'overall_score' => $overallScore,
            'maturity_level' => $maturityLevel,
            'categories' => $categories,
            'recommendations' => $this->getTPSRecommendations($categories)
        ];
    }
    
    private function getTPSRecommendations($categories) {
        $recommendations = [];
        foreach($categories as $category => $status) {
            if($status == 'Needs Improvement') {
                switch($category) {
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

class GLCController {
    private $model;
    private $tpsModel;
    public function __construct(){ 
        $this->model = new GLCModel(); 
        $this->tpsModel = new TPSModel();
    }
    public function simulate($type,$availableTime,$demand,$cycleTime,$efficiency,$stations=1,$oee=1,$spm=null,$strokePerUnit=1,$durationMonths=1){
        // Calculate based on duration
        if($durationMonths > 1){
            $totalDemand = $this->model->multiMonthDemand($demand, $durationMonths);
            $totalAvailableTime = $availableTime * $durationMonths;
            $tact=$this->model->tactTime($totalAvailableTime,$totalDemand);
            
            if($type=="Press Shop" && $spm){
                $capacity=$this->model->multiMonthCapacityStroke($spm,$availableTime,$efficiency,$oee,$strokePerUnit,$durationMonths);
            } else {
                $capacity=$this->model->multiMonthCapacity($availableTime,$efficiency,$cycleTime,$stations,$oee,$durationMonths);
            }
            
            $loading=$this->model->loading($totalDemand,$cycleTime,$totalAvailableTime);
            $glc=$this->model->glcRatio($totalDemand,$capacity);
        } else {
            $tact=$this->model->tactTime($availableTime,$demand);
            if($type=="Press Shop" && $spm){
                $capacity=$this->model->capacityStroke($spm,$availableTime,$efficiency,$oee,$strokePerUnit);
            } else {
                $capacity=$this->model->capacity($availableTime,$efficiency,$cycleTime,$stations,$oee);
            }
            $loading=$this->model->loading($demand,$cycleTime,$availableTime);
            $glc=$this->model->glcRatio($demand,$capacity);
        }
        
        $status="Capacity OK";
        if($glc<0.8){$status="Under Capacity";}
        elseif($glc>1){$status="Over Capacity";}
        
        return ["type"=>$type,"availableTime"=>$availableTime,"demand"=>$demand,"cycleTime"=>$cycleTime,
                "efficiency"=>$efficiency,"stations"=>$stations,"oee"=>$oee,"spm"=>$spm,"strokePerUnit"=>$strokePerUnit,
                "duration_months"=>$durationMonths,
                "tact_time"=>$tact,"capacity"=>$capacity,"loading"=>$loading,"glc_ratio"=>$glc,"status"=>$status];
    }
    
    public function simulateTPS($tpsData) {
        $results = [];
        
        // 7 Muda Analysis
        if(isset($tpsData['waste'])) {
            $results['waste_analysis'] = $this->tpsModel->analyzeWaste(
                $tpsData['waste']['overproduction'],
                $tpsData['waste']['waiting'],
                $tpsData['waste']['transportation'],
                $tpsData['waste']['overprocessing'],
                $tpsData['waste']['inventory'],
                $tpsData['waste']['motion'],
                $tpsData['waste']['defects']
            );
        }
        
        // JIT Metrics
        if(isset($tpsData['jit'])) {
            $results['lead_time'] = $this->tpsModel->leadTime(
                $tpsData['jit']['processing_time'],
                $tpsData['jit']['waiting_time'],
                $tpsData['jit']['transport_time']
            );
            $results['kanban'] = $this->tpsModel->kanbanCalculation(
                $tpsData['jit']['daily_demand'],
                $tpsData['jit']['container_size'],
                $tpsData['jit']['safety_stock'],
                $tpsData['jit']['lead_time_days']
            );
            $results['inventory_turnover'] = $this->tpsModel->inventoryTurnover(
                $tpsData['jit']['cogs'],
                $tpsData['jit']['average_inventory']
            );
        }
        
        // Jidoka Metrics
        if(isset($tpsData['jidoka'])) {
            $results['first_pass_yield'] = $this->tpsModel->firstPassYield(
                $tpsData['jidoka']['total_units'],
                $tpsData['jidoka']['good_units']
            );
            $results['defect_rate'] = $this->tpsModel->defectRate(
                $tpsData['jidoka']['total_units'],
                $tpsData['jidoka']['defective_units']
            );
            $results['andon_status'] = $this->tpsModel->andonStatus(
                $tpsData['jidoka']['quality_score'],
                $tpsData['jidoka']['efficiency_score']
            );
        }
        
        // Kaizen Metrics
        if(isset($tpsData['kaizen'])) {
            $results['improvement_rate'] = $this->tpsModel->improvementRate(
                $tpsData['kaizen']['current_value'],
                $tpsData['kaizen']['previous_value']
            );
            $results['suggestion_participation'] = $this->tpsModel->suggestionParticipation(
                $tpsData['kaizen']['total_suggestions'],
                $tpsData['kaizen']['total_employees']
            );
        }
        
        // Standardized Work
        if(isset($tpsData['standardized_work'])) {
            $results['work_combination'] = $this->tpsModel->workCombinationTable(
                $tpsData['standardized_work']['task_times']
            );
        }
        
        // 5S Audit
        if(isset($tpsData['visual_management'])) {
            $results['5s_score'] = $this->tpsModel->calculate5SScore(
                $tpsData['visual_management']['sort'],
                $tpsData['visual_management']['set_in_order'],
                $tpsData['visual_management']['shine'],
                $tpsData['visual_management']['standardize'],
                $tpsData['visual_management']['sustain']
            );
        }
        
        // Heijunka
        if(isset($tpsData['heijunka'])) {
            $results['production_leveling'] = $this->tpsModel->productionLevelingIndex(
                $tpsData['heijunka']['daily_demand'],
                $tpsData['heijunka']['standard_deviation']
            );
        }
        
        // SMED
        if(isset($tpsData['smed'])) {
            $results['smed_improvement'] = $this->tpsModel->smedImprovement(
                $tpsData['smed']['current_changeover'],
                $tpsData['smed']['target_changeover']
            );
        }
        
        // Value Added Ratio
        if(isset($tpsData['value_stream'])) {
            $results['value_added_ratio'] = $this->tpsModel->valueAddedRatio(
                $tpsData['value_stream']['value_added_time'],
                $tpsData['value_stream']['total_lead_time']
            );
        }
        
        // Root Cause Analysis
        if(isset($tpsData['root_cause'])) {
            $results['five_whys'] = $this->tpsModel->fiveWhysAnalysis(
                $tpsData['root_cause']['problem'],
                $tpsData['root_cause']['whys']
            );
            $results['fishbone'] = $this->tpsModel->analyzeFishbone(
                $tpsData['root_cause']['fishbone_causes']
            );
        }
        
        return $results;
    }
    
    public function calculateTPSMaturity($tpsResults) {
        $metrics = [];
        
        // Collect metrics from TPS results
        if(isset($tpsResults['first_pass_yield'])) $metrics['first_pass_yield'] = $tpsResults['first_pass_yield'];
        if(isset($tpsResults['5s_score'])) $metrics['5s_score'] = $tpsResults['5s_score'];
        if(isset($tpsResults['inventory_turnover'])) $metrics['inventory_turnover'] = $tpsResults['inventory_turnover'];
        if(isset($tpsResults['lead_time'])) $metrics['lead_time'] = $tpsResults['lead_time'];
        if(isset($tpsResults['smed_improvement'])) $metrics['smed_improvement'] = $tpsResults['smed_improvement'];
        if(isset($tpsResults['suggestion_participation'])) $metrics['suggestion_participation'] = $tpsResults['suggestion_participation'];
        if(isset($tpsResults['value_added_ratio'])) $metrics['value_added_ratio'] = $tpsResults['value_added_ratio'];
        
        // Default OEE if not provided (use efficiency from basic simulation)
        if(!isset($metrics['oee']) && isset($_POST['efficiency'])) {
            $metrics['oee'] = $_POST['efficiency'];
        }
        
        return $this->tpsModel->calculateTPSMaturity($metrics);
    }
}
function showForm(){
    $storage = new DataStorageManager();
    $plants = $storage->getPlants();
    $currentYear = date('Y');
    $currentMonth = date('m');

    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>GLC Simulation - TPS Standard | Enterprise Edition</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
:root{
--primary:#1e40af;
--primary-dark:#1e3a8a;
--primary-light:#3b82f6;
--secondary:#64748b;
--success:#059669;
--warning:#d97706;
--danger:#dc2626;
--background:#f8fafc;
--surface:#ffffff;
--border:#e2e8f0;
--text-primary:#1e293b;
--text-secondary:#64748b;
--shadow-sm:0 1px 2px 0 rgba(0,0,0,0.05);
--shadow-md:0 4px 6px -1px rgba(0,0,0,0.1),0 2px 4px -1px rgba(0,0,0,0.06);
--shadow-lg:0 10px 15px -3px rgba(0,0,0,0.1),0 4px 6px -2px rgba(0,0,0,0.05);
--radius-md:0.5rem;
--radius-lg:0.75rem;
}
body{font-family:"Inter",Segoe UI,Arial,sans-serif;background:var(--background);color:var(--text-primary);line-height:1.6;min-height:100vh;}
.container{display:flex;flex-direction:row;gap:1.5rem;padding:1.5rem;max-width:1800px;margin:0 auto;}
.left{flex:0 0 45%;min-width:400px;}
.right{flex:1;min-width:400px;}
.card{background:var(--surface);padding:1.5rem;margin-bottom:1.5rem;border-radius:var(--radius-lg);box-shadow:var(--shadow-md);border:1px solid var(--border);}
.card h1{font-size:1.75rem;font-weight:700;color:var(--primary-dark);margin-bottom:0.5rem;}
.card h2{font-size:1.25rem;font-weight:600;color:var(--text-primary);margin-bottom:1rem;}
.card h3{font-size:1.1rem;font-weight:600;color:var(--primary);margin-bottom:0.75rem;}
label{display:block;font-weight:500;font-size:0.875rem;color:var(--text-secondary);margin-bottom:0.375rem;}
input,select{width:100%;padding:0.75rem 1rem;margin-bottom:1rem;border:1px solid var(--border);border-radius:var(--radius-md);font-size:0.9rem;color:var(--text-primary);background:var(--surface);transition:border-color 0.2s,box-shadow 0.2s;}
input:focus,select:focus{outline:none;border-color:var(--primary-light);box-shadow:0 0 0 3px rgba(59,130,246,0.1);}
button{background:var(--primary);color:#fff;padding:0.75rem 1.5rem;border:none;border-radius:var(--radius-md);font-weight:500;font-size:0.9rem;cursor:pointer;transition:background 0.2s,transform 0.1s;}
button:hover{background:var(--primary-dark);}
button:active{transform:scale(0.98);}
table{border-collapse:collapse;width:100%;margin-top:1rem;background:var(--surface);border-radius:var(--radius-md);overflow:hidden;}
table,th,td{border:1px solid var(--border);}
th{background:var(--background);font-weight:600;font-size:0.875rem;color:var(--text-secondary);padding:0.75rem 1rem;text-align:left;}
td{padding:0.75rem 1rem;font-size:0.9rem;}
tr:hover{background:var(--background);}
.success{color:var(--success);font-weight:600;}
.warning{color:var(--danger);font-weight:600;}
details{margin-top:1rem;background:var(--background);border-radius:var(--radius-md);overflow:hidden;}
details summary{padding:0.75rem 1rem;cursor:pointer;font-weight:500;color:var(--primary);background:var(--surface);border:1px solid var(--border);}
details summary:hover{background:var(--background);}
details p{padding:1rem;margin:0;}
.tabs{display:flex;flex-wrap:wrap;gap:0.5rem;margin-bottom:1.5rem;padding-bottom:0.5rem;border-bottom:2px solid var(--border);}
.tab{padding:0.625rem 1.25rem;cursor:pointer;background:var(--surface);border:1px solid var(--border);border-radius:var(--radius-md);font-size:0.875rem;font-weight:500;color:var(--text-secondary);transition:all 0.2s;}
.tab:hover{background:var(--background);color:var(--primary);}
.tab.active{background:var(--primary);color:#fff;border-color:var(--primary);}
.tab-content{display:none;}
.tab-content.active{display:block;}
.tps-section{background:var(--background);padding:1.25rem;margin:1rem 0;border-radius:var(--radius-md);border:1px solid var(--border);}
.tps-section h3{margin-top:0;color:var(--primary);font-size:1rem;border-bottom:2px solid var(--border);padding-bottom:0.5rem;margin-bottom:1rem;}
.metric-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-top:1rem;}
.metric-box{background:var(--surface);padding:1.25rem;border:1px solid var(--border);border-radius:var(--radius-md);transition:box-shadow 0.2s;}
.metric-box:hover{box-shadow:var(--shadow-md);}
.metric-label{font-size:0.75rem;font-weight:600;color:var(--text-secondary);text-transform:uppercase;letter-spacing:0.025em;margin-bottom:0.5rem;}
.metric-value{font-size:1.5rem;font-weight:700;color:var(--primary-dark);}
.status-indicator{display:inline-block;width:10px;height:10px;border-radius:50%;margin-right:0.5rem;}
.status-green{background:var(--success);box-shadow:0 0 0 3px rgba(5,150,105,0.2);}
.status-yellow{background:var(--warning);box-shadow:0 0 0 3px rgba(217,119,6,0.2);}
.status-red{background:var(--danger);box-shadow:0 0 0 3px rgba(220,38,38,0.2);}
.workflow-step{border-left:4px solid var(--primary);padding:1.25rem;margin:1rem 0;background:var(--surface);border-radius:0 var(--radius-md) var(--radius-md) 0;border:1px solid var(--border);border-left-width:4px;}
.workflow-step.active{border-left-color:var(--success);background:#f0fdf4;}
.workflow-step.completed{border-left-color:var(--primary);background:#eff6ff;}
.workflow-number{display:inline-flex;align-items:center;justify-content:center;width:2rem;height:2rem;background:var(--primary);color:#fff;border-radius:50%;font-weight:700;font-size:0.875rem;margin-right:0.75rem;}
pre{background:var(--background);padding:1rem;border-radius:var(--radius-md);overflow-x:auto;font-size:0.875rem;border:1px solid var(--border);margin:0.5rem 0;}
@media(max-width:1024px){
.container{flex-direction:column;}
.left,.right{flex:1;min-width:100%;}
}
</style></head><body>
<div class="container">
<div class="left">
<div class="card"><h1>GLC Simulation (TPS Standard)</h1>


<div class="tabs">
<button class="tab active" onclick="showTab(\'basic\')">Basic GLC</button>
<button class="tab" onclick="showTab(\'waste\')">7 Muda</button>
<button class="tab" onclick="showTab(\'jit\')">JIT</button>
<button class="tab" onclick="showTab(\'jidoka\')">Jidoka</button>
<button class="tab" onclick="showTab(\'kaizen\')">Kaizen</button>
<button class="tab" onclick="showTab(\'visual\')">5S & Visual</button>
<button class="tab" onclick="showTab(\'heijunka\')">Heijunka</button>
<button class="tab" onclick="showTab(\'problems\')">Problem Solving</button>
<button class="tab" onclick="showTab(\'workflow\')">Workflow Wizard</button>
<button class="tab" onclick="showTab(\'dashboard\')">Dashboard</button>
<button class="tab" onclick="showTab(\'history\')">History</button>
</div>

<div id="basic" class="tab-content active">
<form method="POST">
<input type="hidden" name="tab" value="basic">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelect" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelect" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelect" required onchange="toggleDurationFields()">';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
<div>
<label>Duration:</label>
<select name="duration" id="durationSelect" onchange="toggleDurationFields()">
<option value="1">1 Month</option>
<option value="4">4 Months (Quarter)</option>
<option value="6">6 Months (Half Year)</option>
<option value="12">12 Months (Yearly)</option>
</select>
</div>
</div>
</div>
<div id="endMonthContainer" style="display:none;">
<label>End Month:</label>
<select name="endMonth" id="endMonthSelect">';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'">'.$m.'</option>';
}
echo '</select>
</div>
<label>Simulation Type:</label>
<select name="type" id="typeSelect" onchange="togglePressFields()">
<option>Conveyor Line</option><option>Non Conveyor Line</option><option>Press Shop</option><option>Daily Operation</option>
</select>
<label>Available Time (minutes):</label><input type="number" name="availableTime" required>
<label>Demand (units):</label><input type="number" name="demand" required>
<label>Cycle Time (minutes/unit):</label><input type="number" step="0.01" name="cycleTime" required>
<label>Efficiency (0-1):</label><input type="number" step="0.01" name="efficiency" required>
<label>Stations:</label><input type="number" name="stations" value="1">
<label>OEE (0-1):</label><input type="number" step="0.01" name="oee" value="1">
<div id="pressFields" style="display:none;">
<label>Stroke per Minute (SPM):</label><input type="number" name="spm">
<label>Stroke per Unit:</label><input type="number" name="strokePerUnit" value="1">
</div>
<button type="submit">Simulate Basic GLC</button></form>

<div class="tps-section">
<h2>Help - Formula GLC</h2>
<details><summary>Conveyor Line</summary>
<p><b>Formula:</b> Capacity = (Available Time × Efficiency × Stations) ÷ Cycle Time</p></details>
<details><summary>Non Conveyor Line</summary>
<p><b>Formula:</b> Capacity = (Available Time × Efficiency × OEE) ÷ Cycle Time</p></details>
<details><summary>Press Shop</summary>
<p><b>Formula Waktu:</b> Capacity = (Available Time × Efficiency × OEE) ÷ Cycle Time</p>
<p><b>Formula Stroke:</b> Capacity = (SPM × Available Time × Efficiency × OEE) ÷ Stroke per Unit</p></details>
<details><summary>Daily Operation</summary>
<p><b>Formula:</b> Capacity = (Total Available Time × Efficiency) ÷ Cycle Time</p></details>
</div>

<div class="card" id="workflowResult" style="display:none;">
<h2>Workflow & Formula Results</h2>
<canvas id="glcChart"></canvas>
</div>
<div class="card" id="workflowResultMinutes" style="display:none;">
<h2>Time Analysis</h2>
<canvas id="glcChartMinutes"></canvas>
</div>
</div>

<div id="waste" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="waste">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectWaste" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectWaste" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectWaste" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>7 Muda (Waste) Analysis</h3>
<label>Overproduction (units/time):</label><input type="number" step="0.01" name="waste_overproduction" value="0">
<label>Waiting (minutes):</label><input type="number" step="0.01" name="waste_waiting" value="0">
<label>Transportation (distance/time):</label><input type="number" step="0.01" name="waste_transportation" value="0">
<label>Overprocessing (time/effort):</label><input type="number" step="0.01" name="waste_overprocessing" value="0">
<label>Inventory (units/value):</label><input type="number" step="0.01" name="waste_inventory" value="0">
<label>Motion (movement/time):</label><input type="number" step="0.01" name="waste_motion" value="0">
<label>Defects (units/time):</label><input type="number" step="0.01" name="waste_defects" value="0">
</div>
<button type="submit">Analyze Waste</button></form>
</div>

<div id="jit" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="jit">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectJit" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectJit" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectJit" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>Just-in-Time Metrics</h3>
<label>Processing Time (minutes):</label><input type="number" step="0.01" name="jit_processing_time" value="0">
<label>Waiting Time (minutes):</label><input type="number" step="0.01" name="jit_waiting_time" value="0">
<label>Transport Time (minutes):</label><input type="number" step="0.01" name="jit_transport_time" value="0">
<label>Daily Demand (units):</label><input type="number" name="jit_daily_demand" value="100">
<label>Container Size (units):</label><input type="number" name="jit_container_size" value="10">
<label>Safety Stock (units):</label><input type="number" name="jit_safety_stock" value="20">
<label>Lead Time (days):</label><input type="number" step="0.01" name="jit_lead_time_days" value="2">
<label>Cost of Goods Sold ($):</label><input type="number" step="0.01" name="jit_cogs" value="0">
<label>Average Inventory ($):</label><input type="number" step="0.01" name="jit_average_inventory" value="0">
</div>
<button type="submit">Calculate JIT Metrics</button></form>
</div>

<div id="jidoka" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="jidoka">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectJidoka" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectJidoka" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectJidoka" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>Jidoka (Built-in Quality)</h3>
<label>Total Units Produced:</label><input type="number" name="jidoka_total_units" value="100">
<label>Good Units (First Pass):</label><input type="number" name="jidoka_good_units" value="95">
<label>Defective Units:</label><input type="number" name="jidoka_defective_units" value="5">
<label>Quality Score (0-1):</label><input type="number" step="0.01" name="jidoka_quality_score" value="0.95">
<label>Efficiency Score (0-1):</label><input type="number" step="0.01" name="jidoka_efficiency_score" value="0.90">
</div>
<button type="submit">Calculate Jidoka Metrics</button></form>
</div>

<div id="kaizen" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="kaizen">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectKaizen" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectKaizen" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectKaizen" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>Kaizen (Continuous Improvement)</h3>
<label>Current Value:</label><input type="number" step="0.01" name="kaizen_current_value" value="100">
<label>Previous Value:</label><input type="number" step="0.01" name="kaizen_previous_value" value="90">
<label>Total Suggestions:</label><input type="number" name="kaizen_total_suggestions" value="50">
<label>Total Employees:</label><input type="number" name="kaizen_total_employees" value="20">
</div>
<button type="submit">Calculate Kaizen Metrics</button></form>
</div>

<div id="visual" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="visual">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectVisual" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectVisual" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectVisual" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>5S Audit (Visual Management)</h3>
<label>Sort (Seiri) Score (1-5):</label><input type="number" step="1" min="1" max="5" name="visual_sort" value="4">
<label>Set in Order (Seiton) Score (1-5):</label><input type="number" step="1" min="1" max="5" name="visual_set_in_order" value="4">
<label>Shine (Seiso) Score (1-5):</label><input type="number" step="1" min="1" max="5" name="visual_shine" value="4">
<label>Standardize (Seiketsu) Score (1-5):</label><input type="number" step="1" min="1" max="5" name="visual_standardize" value="4">
<label>Sustain (Shitsuke) Score (1-5):</label><input type="number" step="1" min="1" max="5" name="visual_sustain" value="4">
</div>
<button type="submit">Calculate 5S Score</button></form>
</div>

<div id="heijunka" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="heijunka">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectHeijunka" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectHeijunka" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectHeijunka" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>Heijunka (Production Leveling)</h3>
<label>Daily Demand (units):</label><input type="number" name="heijunka_daily_demand" value="100">
<label>Standard Deviation:</label><input type="number" step="0.01" name="heijunka_standard_deviation" value="15">
</div>
<div class="tps-section">
<h3>SMED (Single-Minute Exchange of Die)</h3>
<label>Current Changeover Time (minutes):</label><input type="number" step="0.01" name="smed_current_changeover" value="60">
<label>Target Changeover Time (minutes):</label><input type="number" step="0.01" name="smed_target_changeover" value="10">
</div>
<div class="tps-section">
<h3>Value Stream Mapping</h3>
<label>Value Added Time (minutes):</label><input type="number" step="0.01" name="vsm_value_added_time" value="30">
<label>Total Lead Time (minutes):</label><input type="number" step="0.01" name="vsm_total_lead_time" value="120">
</div>
<button type="submit">Calculate Heijunka & VSM</button></form>
</div>

<div id="problems" class="tab-content">
<form method="POST">
<input type="hidden" name="tab" value="problems">
<div class="tps-section">
<h3>📊 Simulation Context</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<div>
<label>Plant:</label>
<select name="plant" id="plantSelectProblems" required>
<option value="">-- Select Plant --</option>';
foreach($plants as $plant) {
    echo '<option value="'.$plant.'">'.$plant.'</option>';
}
echo '</select>
</div>
<div>
<label>Year:</label>
<select name="year" id="yearSelectProblems" required>';
for($y = $currentYear; $y >= $currentYear - 5; $y--) {
    echo '<option value="'.$y.'"'.($y == $currentYear ? ' selected' : '').'>'.$y.'</option>';
}
echo '</select>
</div>
<div>
<label>Month:</label>
<select name="month" id="monthSelectProblems" required>';
for($m = 1; $m <= 12; $m++) {
    echo '<option value="'.$m.'"'.($m == $currentMonth ? ' selected' : '').'>'.$m.'</option>';
}
echo '</select>
</div>
</div>
</div>
<div class="tps-section">
<h3>5 Whys Analysis (Root Cause Analysis)</h3>
<label>Problem Statement:</label><input type="text" name="problem_statement" placeholder="Describe the problem..." value="">
<label>Why 1:</label><input type="text" name="why_1" placeholder="Why did this happen?" value="">
<label>Why 2:</label><input type="text" name="why_2" placeholder="Why?" value="">
<label>Why 3:</label><input type="text" name="why_3" placeholder="Why?" value="">
<label>Why 4:</label><input type="text" name="why_4" placeholder="Why?" value="">
<label>Why 5 (Root Cause):</label><input type="text" name="why_5" placeholder="Root cause?" value="">
</div>
<div class="tps-section">
<h3>Fishbone Diagram (Ishikawa)</h3>
<p><strong>Man (People):</strong> <input type="text" name="fishbone_man" placeholder="Comma-separated causes" value=""></p>
<p><strong>Machine (Equipment):</strong> <input type="text" name="fishbone_machine" placeholder="Comma-separated causes" value=""></p>
<p><strong>Material (Raw Materials):</strong> <input type="text" name="fishbone_material" placeholder="Comma-separated causes" value=""></p>
<p><strong>Method (Process):</strong> <input type="text" name="fishbone_method" placeholder="Comma-separated causes" value=""></p>
<p><strong>Environment:</strong> <input type="text" name="fishbone_environment" placeholder="Comma-separated causes" value=""></p>
<p><strong>Measurement:</strong> <input type="text" name="fishbone_measurement" placeholder="Comma-separated causes" value=""></p>
</div>
<button type="submit">Analyze Problem</button></form>
</div>

<div id="dashboard" class="tab-content">
<div class="tps-section">
<h3>📈 Multi-Plant Performance Dashboard</h3>
<div id="dashboardContent">
<p>Select plant and time period to view aggregated performance data.</p>
</div>
</div>
<div class="tps-section">
<h3>Filter Options</h3>
<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;">
<button onclick="loadDashboardData()">Load Dashboard Data</button>
<button onclick="exportDashboard()">Export Data</button>
</div>
</div>
<div class="tps-section">
<h3>Performance Comparison</h3>
<div id="comparisonContent">
<canvas id="comparisonChart"></canvas>
</div>
</div>
</div>

<div id="history" class="tab-content">
<div class="tps-section">
<h3>📋 Simulation History</h3>
<div id="historyContent">
<p>No historical data available.</p>
</div>
</div>
<div class="tps-section">
<h3>Filter History</h3>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;">
<button onclick="loadHistory()">Load History</button>
<button onclick="clearHistory()">Clear History</button>
<button onclick="exportHistory()">Export History</button>
</div>
</div>
</div>

<div id="workflow" class="tab-content">
<div class="tps-section">
<h3>🎯 TPS Implementation Workflow Wizard</h3>
<p>Follow this structured workflow to implement Toyota Production System step by step:</p>
</div>

<div class="workflow-step" id="step1">
<span class="workflow-number">1</span>
<h4>Step 1: Current State Analysis</h4>
<p>Analyze your current production performance using the Basic GLC simulation to understand capacity vs demand.</p>
<ul>
<li>Complete Basic GLC simulation for your plant</li>
<li>Identify current bottlenecks and capacity constraints</li>
<li>Document current OEE, efficiency, and cycle times</li>
<li>Button: <button onclick="showTab(\'basic\')">Go to Basic GLC →</button></li>
</ul>
</div>

<div class="workflow-step" id="step2">
<span class="workflow-number">2</span>
<h4>Step 2: Waste Identification (7 Muda)</h4>
<p>Identify and quantify the 7 types of waste in your current processes.</p>
<ul>
<li>Conduct 7 Muda analysis to identify waste sources</li>
<li>Prioritize waste elimination opportunities</li>
<li>Set targets for waste reduction</li>
<li>Button: <button onclick="showTab(\'waste\')">Go to 7 Muda Analysis →</button></li>
</ul>
</div>

<div class="workflow-step" id="step3">
<span class="workflow-number">3</span>
<h4>Step 3: Just-in-Time Implementation</h4>
<p>Implement JIT principles to reduce inventory and improve flow.</p>
<ul>
<li>Analyze current lead times and inventory levels</li>
<li>Calculate kanban requirements</li>
<li>Implement pull system and reduce batch sizes</li>
<li>Button: <button onclick="showTab(\'jit\')">Go to JIT Analysis →</button></li>
</ul>
</div>

<div class="workflow-step" id="step4">
<span class="workflow-number">4</span>
<h4>Step 4: Quality at Source (Jidoka)</h4>
<p>Implement built-in quality to detect and prevent defects at the source.</p>
<ul>
<li>Measure current First Pass Yield and defect rates</li>
<li>Implement Andon system for immediate problem detection</li>
<li>Train operators on quality standards and problem detection</li>
<li>Button: <button onclick="showTab(\'jidoka\')">Go to Jidoka Analysis →</button></li>
</ul>
</div>

<div class="workflow-step" id="step5">
<span class="workflow-number">5</span>
<h4>Step 5: Standardized Work</h4>
<p>Develop and implement standardized work processes.</p>
<ul>
<li>Document current work procedures</li>
<li>Create work combination tables</li>
<li>Implement cycle time balancing</li>
<li>Button: <button onclick="showTab(\'kaizen\')">Go to Kaizen for continuous improvement →</button></li>
</ul>
</div>

<div class="workflow-step" id="step6">
<span class="workflow-number">6</span>
<h4>Step 6: Visual Management (5S)</h4>
<p>Implement 5S methodology for workplace organization and visual controls.</p>
<ul>
<li>Conduct initial 5S audit</li>
<li>Implement Sort, Set in Order, Shine, Standardize, Sustain</li>
<li>Establish visual management boards</li>
<li>Button: <button onclick="showTab(\'visual\')">Go to 5S Analysis →</button></li>
</ul>
</div>

<div class="workflow-step" id="step7">
<span class="workflow-number">7</span>
<h4>Step 7: Production Leveling (Heijunka)</h4>
<p>Implement production leveling to smooth production flow.</p>
<ul>
<li>Analyze production volume variability</li>
<li>Implement mixed-model scheduling</li>
<li>Reduce changeover times using SMED</li>
<li>Button: <button onclick="showTab(\'heijunka\')">Go to Heijunka Analysis →</button></li>
</ul>
</div>

<div class="workflow-step" id="step8">
<span class="workflow-number">8</span>
<h4>Step 8: Problem Solving Culture</h4>
<p>Establish systematic problem-solving using 5 Whys and Root Cause Analysis.</p>
<ul>
<li>Train teams on 5 Whys methodology</li>
<li>Implement fishbone analysis for complex problems</li>
<li>Document and share lessons learned</li>
<li>Button: <button onclick="showTab(\'problems\')">Go to Problem Solving →</button></li>
</ul>
</div>

<div class="workflow-step" id="step9">
<span class="workflow-number">9</span>
<h4>Step 9: Performance Monitoring</h4>
<p>Use the Dashboard to monitor performance across plants and time periods.</p>
<ul>
<li>Track key metrics across multiple plants</li>
<li>Compare performance month-over-month and year-over-year</li>
<li>Identify best practices and areas for improvement</li>
<li>Button: <button onclick="showTab(\'dashboard\')">Go to Dashboard →</button></li>
</ul>
</div>

<div class="workflow-step" id="step10">
<span class="workflow-number">10</span>
<h4>Step 10: Continuous Improvement (Kaizen)</h4>
<p>Establish a culture of continuous improvement.</p>
<ul>
<li>Set up suggestion system and track participation</li>
<li>Implement regular Kaizen events</li>
<li>Measure and communicate improvement results</li>
<li>Return to Step 1 for continuous PDCA cycle</li>
<li>Button: <button onclick="showTab(\'kaizen\')">Go to Kaizen Analysis →</button></li>
</ul>
</div>

<div class="tps-section">
<h3>📊 TPS Implementation Checklist</h3>
<div style="background:#e8f5e9;padding:15px;border-radius:5px;margin-top:10px;">
<h4>Phase 1: Foundation (Steps 1-3)</h4>
<ul style="list-style:none;padding:0;">
<li><input type="checkbox"> Current state analysis completed</li>
<li><input type="checkbox"> Waste identified and quantified</li>
<li><input type="checkbox"> JIT principles implemented</li>
</ul>
</div>

<div style="background:#e3f2fd;padding:15px;border-radius:5px;margin-top:10px;">
<h4>Phase 2: Quality & Standardization (Steps 4-6)</h4>
<ul style="list-style:none;padding:0;">
<li><input type="checkbox"> Jidoka (Quality at Source) implemented</li>
<li><input type="checkbox"> Standardized work documented</li>
<li><input type="checkbox"> 5S methodology implemented</li>
</ul>
</div>

<div style="background:#fff3e0;padding:15px;border-radius:5px;margin-top:10px;">
<h4>Phase 3: Flow & Improvement (Steps 7-10)</h4>
<ul style="list-style:none;padding:0;">
<li><input type="checkbox"> Production leveling implemented</li>
<li><input type="checkbox"> Problem-solving culture established</li>
<li><input type="checkbox"> Performance monitoring system active</li>
<li><input type="checkbox"> Continuous improvement process ongoing</li>
</ul>
</div>
</div>

<div class="tps-section">
<h3>🎯 Implementation Timeline</h3>
<table style="width:100%;border-collapse:collapse;">
<tr><th>Phase</th><th>Duration</th><th>Key Activities</th><th>Success Criteria</th></tr>
<tr><td>Phase 1</td><td>1-2 months</td><td>Analysis, waste identification, JIT setup</td><td>Basic metrics established, waste reduced by 20%</td></tr>
<tr><td>Phase 2</td><td>2-3 months</td><td>Quality systems, standardization, 5S</td><td>First Pass Yield >95%, 5S score >80%</td></tr>
<tr><td>Phase 3</td><td>3-6 months</td><td>Production leveling, problem solving, Kaizen</td><td>OEE >85%, suggestion participation >60%</td></tr>
</table>
</div>
</div>
</div>
</div>

<div class="right">
<div class="card" id="tpsDashboard">
<h2>TPS Performance Dashboard (Toyota Standards)</h2>
<div class="metric-grid">
<div class="metric-box"><div class="metric-label">TPS Maturity Level</div><div class="metric-value">-</div></div>
<div class="metric-box"><div class="metric-label">Overall OEE Target</div><div class="metric-value">85%+</div></div>
<div class="metric-box"><div class="metric-label">First Pass Yield Target</div><div class="metric-value">99%+</div></div>
<div class="metric-box"><div class="metric-label">Inventory Turns Target</div><div class="metric-value">12+</div></div>
</div>
<div class="tps-section">
<h3>Toyota Production System Benchmarks</h3>
<table>
<tr><th>Metric</th><th>World-Class</th><th>Good</th><th>Needs Improvement</th></tr>
<tr><td>OEE</td><td>>85%</td><td>70-85%</td><td><70%</td></tr>
<tr><td>First Pass Yield</td><td>>99%</td><td>95-99%</td><td><95%</td></tr>
<tr><td>Inventory Turns</td><td>>12</td><td>8-12</td><td><8</td></tr>
<tr><td>Lead Time</td><td><1 week</td><td>1-4 weeks</td><td>>4 weeks</td></tr>
<tr><td>Changeover Time</td><td><10 min</td><td>10-30 min</td><td>>30 min</td></tr>
<tr><td>5S Score</td><td>>90%</td><td>80-90%</td><td><80%</td></tr>
<tr><td>Suggestion Participation</td><td>>70%</td><td>50-70%</td><td><50%</td></tr>
</table>
</div>
<div class="tps-section">
<h3>TPS Implementation Checklist</h3>
<ul>
<li><input type="checkbox"> Just-in-Time (Pull System, Kanban)</li>
<li><input type="checkbox"> Jidoka (Quality at Source, Andon)</li>
<li><input type="checkbox"> Standardized Work</li>
<li><input type="checkbox"> 5S Implementation</li>
<li><input type="checkbox"> Continuous Improvement (Kaizen)</li>
<li><input type="checkbox"> Heijunka (Production Leveling)</li>
<li><input type="checkbox"> Visual Management</li>
<li><input type="checkbox"> Total Productive Maintenance</li>
<li><input type="checkbox"> Value Stream Mapping</li>
<li><input type="checkbox"> Root Cause Analysis (5 Whys)</li>
</ul>
</div>
</div>
<div class="card" id="summaryTable"></div>
<div class="card" id="tpsResults"></div>
</div>
</div>
<script>
function showTab(tabName){
  document.querySelectorAll(\'.tab\').forEach(t => t.classList.remove(\'active\'));
  document.querySelectorAll(\'.tab-content\').forEach(c => c.classList.remove(\'active\'));
  document.querySelector(\'.tab[onclick="showTab(\\\'\'+tabName+\'\\\')"]\').classList.add(\'active\');
  document.getElementById(tabName).classList.add(\'active\');
}
function togglePressFields(){
  var type=document.getElementById("typeSelect").value;
  document.getElementById("pressFields").style.display=(type=="Press Shop")?"block":"none";
}
function toggleDurationFields(){
  var duration=document.getElementById("durationSelect").value;
  var endMonthContainer=document.getElementById("endMonthContainer");
  var startMonth=parseInt(document.getElementById("monthSelect").value);
  
  if(duration=="1"){
    endMonthContainer.style.display="none";
  }else{
    endMonthContainer.style.display="block";
    // Auto-calculate end month
    var endMonth=startMonth+parseInt(duration)-1;
    if(endMonth>12) endMonth=endMonth-12;
    document.getElementById("endMonthSelect").value=endMonth;
  }
}
function loadHistoricalData(){
  var plant=document.getElementById("plantSelect").value;
  var year=document.getElementById("yearSelect").value;
  var month=document.getElementById("monthSelect").value;
  if(!plant){alert("Please select a plant");return;}
  window.location.href="?action=load&plant="+encodeURIComponent(plant)+"&year="+year+"&month="+month;
}
function loadDashboardData(){
  var plant=document.getElementById("plantSelect").value;
  var year=document.getElementById("yearSelect").value;
  var month=document.getElementById("monthSelect").value;
  window.location.href="?action=dashboard&plant="+encodeURIComponent(plant)+"&year="+year+"&month="+month;
}
function loadHistory(){
  var plant=document.getElementById("plantSelect").value;
  var year=document.getElementById("yearSelect").value;
  var month=document.getElementById("monthSelect").value;
  window.location.href="?action=history&plant="+encodeURIComponent(plant)+"&year="+year+"&month="+month;
}
function exportDashboard(){
  alert("Export functionality - Dashboard data will be exported to CSV");
}
function exportHistory(){
  alert("Export functionality - History data will be exported to CSV");
}
function clearHistory(){
  if(confirm("Are you sure you want to clear all simulation history?")){
    window.location.href="?action=clear_history";
  }
}
</script>
</body></html>';
}
function showResult($result){
// Show workflow results in left panel below help
echo '<script>
document.getElementById("workflowResult").style.display = "block";
document.getElementById("workflowResultMinutes").style.display = "block";
</script>';

echo '<div class="card"><h2>Workflow & Formula</h2>';
echo '<p><b>Stage 1 - Tact Time:</b> '.(is_numeric($result['tact_time']) ? number_format($result['tact_time'], 2) : '0').' min/unit</p>';
echo '<pre>Tact Time = Available Time ÷ Demand</pre>';
echo '<p><b>Stage 2 - Capacity:</b> '.(is_numeric($result['capacity']) ? number_format($result['capacity'], 2) : '0').' units</p>';
if($result['type']=="Press Shop" && $result['spm']){
echo '<pre>Capacity (Stroke) = (SPM × Available Time × Efficiency × OEE) ÷ Stroke per Unit</pre>';
}else{
echo '<pre>Capacity = (Available Time × Efficiency × Stations × OEE) ÷ Cycle Time</pre>';
}
echo '<p><b>Stage 3 - Loading:</b> '.(is_numeric($result['loading']) ? number_format($result['loading'], 2) : '0').'</p>';
echo '<pre>Loading = (Demand × Cycle Time) ÷ Available Time</pre>';
echo '<p><b>Stage 4 - GLC Ratio:</b> '.(is_numeric($result['glc_ratio']) ? number_format($result['glc_ratio'], 2) : '0').'</p>';
echo '<pre>GLC = Demand ÷ Capacity</pre>';
echo '<p><b>Status:</b> '.$result['status'].'</p>';
echo '</div>';
// Chart.js dual axis + summary
$statusColor = "#009900"; // default green
if($result['status'] == "Over Capacity") $statusColor = "#cc0000"; // red
elseif($result['status'] == "Under Capacity") $statusColor = "#ff6600"; // orange

// Calculate data in minutes
$availableTimeMinutes = is_numeric($result['availableTime']) ? $result['availableTime'] : 0;
$demandTimeMinutes = (is_numeric($result['demand']) && is_numeric($result['cycleTime'])) ? $result['demand'] * $result['cycleTime'] : 0;
$capacityTimeMinutes = $availableTimeMinutes; // Capacity is based on available time

echo '<script>
// Units Chart
const ctx=document.getElementById("glcChart").getContext("2d");
new Chart(ctx,{
type:"bar",
data:{
labels:["Simulation"],
datasets:[
{type:"line",label:"Capacity",data:['.(is_numeric($result['capacity']) ? number_format($result['capacity'], 2) : '0').'],borderColor:"#0055aa",borderWidth:3,fill:false,yAxisID:"y"},
{type:"bar",label:"Demand",data:['.(is_numeric($result['demand']) ? number_format($result['demand'], 2) : '0').'],backgroundColor:"#009900",yAxisID:"y"},
{type:"line",label:"GLC Ratio",data:['.(is_numeric($result['glc_ratio']) ? number_format($result['glc_ratio'], 2) : '0').'],borderColor:"#cc0000",borderDash:[5,5],fill:false,yAxisID:"y1"}
]},
options:{
responsive:true,
plugins:{
    legend:{position:"bottom"},
    title:{
        display:true,
        text:"Status: '.$result['status'].' (Units)",
        font:{size:16,weight:"bold"},
        color: "'.$statusColor.'"
    }
},
scales:{
y:{beginAtZero:true,title:{display:true,text:"Units"}},
y1:{beginAtZero:true,position:"right",title:{display:true,text:"GLC Ratio"}}
}
}
});

// Minutes Chart
const ctxMinutes=document.getElementById("glcChartMinutes").getContext("2d");
new Chart(ctxMinutes,{
type:"bar",
data:{
labels:["Simulation"],
datasets:[
{type:"line",label:"Available Time",data:['.number_format($availableTimeMinutes, 2).'],borderColor:"#0055aa",borderWidth:3,fill:false,yAxisID:"y"},
{type:"bar",label:"Demand Time",data:['.number_format($demandTimeMinutes, 2).'],backgroundColor:"#009900",yAxisID:"y"},
{type:"line",label:"GLC Ratio",data:['.(is_numeric($result['glc_ratio']) ? number_format($result['glc_ratio'], 2) : '0').'],borderColor:"#cc0000",borderDash:[5,5],fill:false,yAxisID:"y1"}
]},
options:{
responsive:true,
plugins:{
    legend:{position:"bottom"},
    title:{
        display:true,
        text:"Status: '.$result['status'].' (Minutes)",
        font:{size:16,weight:"bold"},
        color: "'.$statusColor.'"
    }
},
scales:{
y:{beginAtZero:true,title:{display:true,text:"Minutes"}},
y1:{beginAtZero:true,position:"right",title:{display:true,text:"GLC Ratio"}}
}
}
});
document.getElementById("summaryTable").innerHTML=`<h2>Input Summary</h2>
<table>
<tr><th>Parameter</th><th>Value</th></tr>
<tr><td>Simulation Type</td><td>'.$result['type'].'</td></tr>
<tr><td>Available Time</td><td>'.(is_numeric($result['availableTime']) ? number_format($result['availableTime'], 2) : '0').' min</td></tr>
<tr><td>Demand</td><td>'.(is_numeric($result['demand']) ? number_format($result['demand'], 2) : '0').' units</td></tr>
<tr><td>Available Capacity</td><td>'.(is_numeric($result['capacity']) ? number_format($result['capacity'], 2) : '0').' units</td></tr>
<tr><td>Tact Time</td><td>'.(is_numeric($result['tact_time']) ? number_format($result['tact_time'], 2) : '0').' min/unit</td></tr>
<tr><td>Cycle Time</td><td>'.(is_numeric($result['cycleTime']) ? number_format($result['cycleTime'], 2) : '0').' min/unit</td></tr>
<tr><td>Loading</td><td>'.(is_numeric($result['loading']) ? number_format($result['loading'], 2) : '0').'</td></tr>
<tr><td>GLC Ratio</td><td>'.(is_numeric($result['glc_ratio']) ? number_format($result['glc_ratio'], 2) : '0').'</td></tr>
<tr><td>Efficiency</td><td>'.(is_numeric($result['efficiency']) ? number_format($result['efficiency'], 2) : '0').'</td></tr>
<tr><td>Stations</td><td>'.(is_numeric($result['stations']) ? number_format($result['stations'], 2) : '0').'</td></tr>
<tr><td>OEE</td><td>'.(is_numeric($result['oee']) ? number_format($result['oee'], 2) : '0').'</td></tr>
<tr><td>SPM</td><td>'.(is_numeric($result['spm']) ? number_format($result['spm'], 2) : '-').'</td></tr>
<tr><td>Stroke per Unit</td><td>'.(is_numeric($result['strokePerUnit']) ? number_format($result['strokePerUnit'], 2) : '-').'</td></tr>
<tr><td>Status</td><td>'.$result['status'].'</td></tr>
</table>`;</script>';
}

function showTPSResult($results, $tab) {
    echo '<div class="card"><h2>TPS Analysis Results - '.ucfirst($tab).'</h2>';
    
    // Show TPS Maturity Assessment if we have enough data
    if(!empty($results)) {
        echo '<div class="tps-section" id="maturityAssessment">';
        echo '<h3>TPS Maturity Assessment</h3>';
        echo '<p>Run multiple TPS analyses to see your overall TPS maturity level.</p>';
        echo '</div>';
    }
    
    switch($tab) {
        case 'waste':
            if(isset($results['waste_analysis'])) {
                $wa = $results['waste_analysis'];
                echo '<div class="metric-grid">';
                echo '<div class="metric-box"><div class="metric-label">Total Waste</div><div class="metric-value">'.(is_numeric($wa['total_waste']) ? number_format($wa['total_waste'], 2) : '0').'</div></div>';
                echo '</div>';
                echo '<h3>Waste Breakdown</h3>';
                echo '<table><tr><th>Waste Type</th><th>Value</th><th>Percentage</th></tr>';
                foreach($wa['waste_breakdown'] as $type => $percent) {
                    $value = isset($wa['waste_values'][$type]) ? $wa['waste_values'][$type] : 0;
                    echo '<tr><td>'.$type.'</td><td>'.(is_numeric($value) ? number_format($value, 2) : '0').'</td><td>'.number_format($percent, 2).'%</td></tr>';
                }
                echo '</table>';
                
                // Chart for waste
                echo '<canvas id="wasteChart" style="margin-top:20px;"></canvas>';
                echo '<script>
                new Chart(document.getElementById("wasteChart"), {
                    type: "pie",
                    data: {
                        labels: '.json_encode(array_keys($wa['waste_breakdown'])).',
                        datasets: [{
                            data: '.json_encode(array_values($wa['waste_breakdown'])).',
                            backgroundColor: ["#FF6384","#36A2EB","#FFCE56","#4BC0C0","#9966FF","#FF9F40","#FF6384"]
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { position: "bottom" } } }
                });
                </script>';
            }
            break;
            
        case 'jit':
            echo '<div class="metric-grid">';
            if(isset($results['lead_time'])) echo '<div class="metric-box"><div class="metric-label">Lead Time</div><div class="metric-value">'.(is_numeric($results['lead_time']) ? number_format($results['lead_time'], 2) : '0').' min</div></div>';
            if(isset($results['kanban'])) echo '<div class="metric-box"><div class="metric-label">Kanban Quantity</div><div class="metric-value">'.(is_numeric($results['kanban']) ? number_format($results['kanban'], 2) : '0').'</div></div>';
            if(isset($results['inventory_turnover'])) echo '<div class="metric-box"><div class="metric-label">Inventory Turnover</div><div class="metric-value">'.(is_numeric($results['inventory_turnover']) ? number_format($results['inventory_turnover'], 2) : '0').'</div></div>';
            echo '</div>';
            break;
            
        case 'jidoka':
            echo '<div class="metric-grid">';
            if(isset($results['first_pass_yield'])) echo '<div class="metric-box"><div class="metric-label">First Pass Yield</div><div class="metric-value">'.(is_numeric($results['first_pass_yield']) ? number_format($results['first_pass_yield'], 2) : '0').'%</div></div>';
            if(isset($results['defect_rate'])) echo '<div class="metric-box"><div class="metric-label">Defect Rate</div><div class="metric-value">'.(is_numeric($results['defect_rate']) ? number_format($results['defect_rate'], 2) : '0').'%</div></div>';
            if(isset($results['andon_status'])) {
                $statusColor = strpos($results['andon_status'], 'GREEN') !== false ? 'status-green' : (strpos($results['andon_status'], 'YELLOW') !== false ? 'status-yellow' : 'status-red');
                echo '<div class="metric-box"><div class="metric-label">Andon Status</div><div class="metric-value"><span class="status-indicator '.$statusColor.'"></span>'.$results['andon_status'].'</div></div>';
            }
            echo '</div>';
            break;
            
        case 'kaizen':
            echo '<div class="metric-grid">';
            if(isset($results['improvement_rate'])) echo '<div class="metric-box"><div class="metric-label">Improvement Rate</div><div class="metric-value">'.(is_numeric($results['improvement_rate']) ? number_format($results['improvement_rate'], 2) : '0').'%</div></div>';
            if(isset($results['suggestion_participation'])) echo '<div class="metric-box"><div class="metric-label">Suggestion Participation</div><div class="metric-value">'.(is_numeric($results['suggestion_participation']) ? number_format($results['suggestion_participation'], 2) : '0').'%</div></div>';
            echo '</div>';
            break;
            
        case 'visual':
            if(isset($results['5s_score'])) {
                $score = $results['5s_score'];
                $statusColor = $score >= 80 ? 'status-green' : ($score >= 60 ? 'status-yellow' : 'status-red');
                echo '<div class="metric-grid">';
                echo '<div class="metric-box"><div class="metric-label">5S Overall Score</div><div class="metric-value"><span class="status-indicator '.$statusColor.'"></span>'.(is_numeric($score) ? number_format($score, 1) : '0').'%</div></div>';
                echo '</div>';
                echo '<p><strong>TPS Benchmark:</strong> Toyota standard requires >90% for world-class 5S implementation.</p>';
            }
            break;
            
        case 'heijunka':
            echo '<div class="metric-grid">';
            if(isset($results['production_leveling'])) {
                $cv = $results['production_leveling'];
                $statusColor = $cv <= 10 ? 'status-green' : ($cv <= 20 ? 'status-yellow' : 'status-red');
                echo '<div class="metric-box"><div class="metric-label">Production Leveling (CV)</div><div class="metric-value"><span class="status-indicator '.$statusColor.'"></span>'.(is_numeric($cv) ? number_format($cv, 2) : '0').'%</div></div>';
            }
            if(isset($results['smed_improvement'])) echo '<div class="metric-box"><div class="metric-label">SMED Improvement</div><div class="metric-value">'.(is_numeric($results['smed_improvement']) ? number_format($results['smed_improvement'], 2) : '0').'%</div></div>';
            if(isset($results['value_added_ratio'])) echo '<div class="metric-box"><div class="metric-label">Value Added Ratio</div><div class="metric-value">'.(is_numeric($results['value_added_ratio']) ? number_format($results['value_added_ratio'], 2) : '0').'%</div></div>';
            echo '</div>';
            break;
            
        case 'problems':
            if(isset($results['five_whys'])) {
                $fw = $results['five_whys'];
                echo '<div class="tps-section"><h3>5 Whys Analysis</h3>';
                echo '<p><strong>Problem:</strong> '.$fw['problem'].'</p>';
                echo '<table><tr><th>Level</th><th>Question</th></tr>';
                foreach($fw['whys'] as $index => $why) {
                    echo '<tr><td>Why '.($index+1).'</td><td>'.$why.'</td></tr>';
                }
                echo '</table>';
                echo '<p><strong>Root Cause (Why '.count($fw['whys']).'):</strong> '.$fw['root_cause'].'</p>';
                echo '<p><strong>Analysis Depth:</strong> '.$fw['depth'].' levels (Toyota standard: 5)</p>';
                echo '</div>';
            }
            
            if(isset($results['fishbone']) && !empty($results['fishbone'])) {
                echo '<div class="tps-section"><h3>Fishbone Diagram Analysis</h3>';
                echo '<table><tr><th>Category</th><th>Description</th><th>Causes</th><th>Count</th></tr>';
                foreach($results['fishbone'] as $category => $data) {
                    echo '<tr><td>'.$category.'</td><td>'.$data['description'].'</td><td>'.implode(', ', $data['causes']).'</td><td>'.$data['count'].'</td></tr>';
                }
                echo '</table>';
                echo '</div>';
            }
            break;
    }
    
    echo '</div>';
}

function showTPSDashboard($controller, $allResults) {
    echo '<div class="card"><h2>TPS Performance Summary</h2>';

    if(!empty($allResults)) {
        $maturity = $controller->calculateTPSMaturity($allResults);
        echo '<div class="metric-grid">';
        echo '<div class="metric-box"><div class="metric-label">TPS Maturity Level</div><div class="metric-value">'.$maturity['maturity_level'].'</div></div>';
        echo '<div class="metric-box"><div class="metric-label">Overall Score</div><div class="metric-value">'.(is_numeric($maturity['overall_score']) ? number_format($maturity['overall_score'], 2) : '0').'%</div></div>';
        echo '</div>';
        
        if(!empty($maturity['categories'])) {
            echo '<h3>Category Performance</h3>';
            echo '<table><tr><th>Category</th><th>Status</th></tr>';
            foreach($maturity['categories'] as $category => $status) {
                $statusColor = $status == 'World-Class' ? 'status-green' : ($status == 'Good' ? 'status-yellow' : 'status-red');
                echo '<tr><td>'.$category.'</td><td><span class="status-indicator '.$statusColor.'"></span>'.$status.'</td></tr>';
            }
            echo '</table>';
        }
        
        if(!empty($maturity['recommendations'])) {
            echo '<h3>TPS Improvement Recommendations</h3>';
            echo '<ul>';
            foreach($maturity['recommendations'] as $rec) {
                echo '<li>'.$rec.'</li>';
            }
            echo '</ul>';
        }
        
        // Update dashboard with maturity level
        echo '<script>
        document.querySelector(\'.metric-box .metric-value\').textContent = \''.$maturity['maturity_level'].'\';
        </script>';
    } else {
        echo '<p>Complete TPS analyses to see your performance summary.</p>';
    }
    
    echo '</div>';
}

function showDashboard($storage, $filters) {
    echo '<div class="card"><h2>Multi-Plant Performance Dashboard</h2>';

    $filterArray = [];
    if(!empty($filters['plant'])) $filterArray['plant'] = $filters['plant'];
    if(!empty($filters['year'])) $filterArray['year'] = $filters['year'];
    if(!empty($filters['month'])) $filterArray['month'] = $filters['month'];

    $aggregatedData = $storage->getAggregatedData($filterArray);

    if(!empty($aggregatedData)) {
        echo '<h3>Aggregated Performance by Plant</h3>';
        echo '<table><tr><th>Plant</th><th>Total Simulations</th><th>Avg Capacity</th><th>Avg Demand</th><th>Avg GLC Ratio</th><th>Avg Efficiency</th><th>Avg OEE</th></tr>';

        foreach($aggregatedData as $plant) {
            echo '<tr>';
            echo '<td>'.$plant['plant'].'</td>';
            echo '<td>'.$plant['total_simulations'].'</td>';
            echo '<td>'.number_format($plant['avg_capacity'], 2).'</td>';
            echo '<td>'.number_format($plant['avg_demand'], 2).'</td>';
            echo '<td>'.number_format($plant['avg_glc_ratio'], 2).'</td>';
            echo '<td>'.number_format($plant['avg_efficiency'], 2).'</td>';
            echo '<td>'.number_format($plant['avg_oee'], 2).'</td>';
            echo '</tr>';
        }
        echo '</table>';

        // Add comparison chart
        echo '<div style="margin-top:20px;"><canvas id="comparisonChart"></canvas></div>';
        echo '<script>
        const comparisonCtx=document.getElementById("comparisonChart").getContext("2d");
        new Chart(comparisonCtx,{
            type:"bar",
            data:{
                labels:'.json_encode(array_column($aggregatedData, 'plant')).',
                datasets:[
                    {label:"Avg Capacity",data:'.json_encode(array_column($aggregatedData, 'avg_capacity')).',backgroundColor:"#0055aa"},
                    {label:"Avg Demand",data:'.json_encode(array_column($aggregatedData, 'avg_demand')).',backgroundColor:"#009900"},
                    {label:"Avg GLC Ratio",data:'.json_encode(array_column($aggregatedData, 'avg_glc_ratio')).',backgroundColor:"#cc0000"}
                ]
            },
            options:{
                responsive:true,
                plugins:{legend:{position:"bottom"}},
                scales:{y:{beginAtZero:true}}
            }
        });
        </script>';
    } else {
        echo '<p>No simulation data available for the selected filters.</p>';
    }

    echo '</div>';
}

function showHistory($storage, $filters) {
    echo '<div class="card"><h2>Simulation History</h2>';

    $filterArray = [];
    if(!empty($filters['plant'])) $filterArray['plant'] = $filters['plant'];
    if(!empty($filters['year'])) $filterArray['year'] = $filters['year'];
    if(!empty($filters['month'])) $filterArray['month'] = $filters['month'];

    $simulations = $storage->getSimulationsByFilter($filterArray);

    if(!empty($simulations)) {
        echo '<table><tr><th>Date</th><th>Plant</th><th>Type</th><th>Year</th><th>Month</th><th>Capacity</th><th>Demand</th><th>GLC Ratio</th><th>Status</th><th>Action</th></tr>';

        foreach($simulations as $sim) {
            $status = "Capacity OK";
            if(isset($sim['results']['glc_ratio'])) {
                if($sim['results']['glc_ratio'] < 0.8) $status = "Under Capacity";
                elseif($sim['results']['glc_ratio'] > 1) $status = "Over Capacity";
            }

            echo '<tr>';
            echo '<td>'.date('Y-m-d H:i', strtotime($sim['timestamp'])).'</td>';
            echo '<td>'.$sim['plant'].'</td>';
            echo '<td>'.$sim['simulation_type'].'</td>';
            echo '<td>'.$sim['year'].'</td>';
            echo '<td>'.$sim['month'].'</td>';
            echo '<td>'.(isset($sim['results']['capacity']) ? number_format($sim['results']['capacity'], 2) : '-').'</td>';
            echo '<td>'.(isset($sim['results']['demand']) ? number_format($sim['results']['demand'], 2) : '-').'</td>';
            echo '<td>'.(isset($sim['results']['glc_ratio']) ? number_format($sim['results']['glc_ratio'], 2) : '-').'</td>';
            echo '<td>'.$status.'</td>';
            echo '<td><a href="?action=delete&id='.$sim['id'].'" onclick="return confirm(\'Delete this simulation?\')">Delete</a></td>';
            echo '</tr>';
        }
        echo '</table>';
    } else {
        echo '<p>No simulation history found for the selected filters.</p>';
    }

    echo '</div>';
}

function loadHistoricalSimulation($storage, $filters) {
    $filterArray = [];
    if(!empty($filters['plant'])) $filterArray['plant'] = $filters['plant'];
    if(!empty($filters['year'])) $filterArray['year'] = $filters['year'];
    if(!empty($filters['month'])) $filterArray['month'] = $filters['month'];

    $simulations = $storage->getSimulationsByFilter($filterArray);

    // Return the most recent simulation for editing
    if(!empty($simulations)) {
        return end($simulations);
    }
    return null;
}

// MAIN
$storage = new DataStorageManager();
$controller = new GLCController();

// Handle GET actions for multi-plant functionality
if($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action'])) {
    $action = $_GET['action'];
    
    switch($action) {
        case 'dashboard':
            showForm();
            showDashboard($storage, $_GET);
            break;
        case 'history':
            showForm();
            showHistory($storage, $_GET);
            break;
        case 'load':
            // Load historical data for editing
            $historicalData = loadHistoricalSimulation($storage, $_GET);
            showForm(); // Would need to pre-fill form with historical data
            break;
        case 'clear_history':
            $storage = new DataStorageManager();
            // Clear all simulation history
            file_put_contents($storage->simulationDataFile, json_encode([]));
            echo '<script>alert("History cleared successfully"); window.location.href="built.php";</script>';
            break;
        case 'delete':
            if(isset($_GET['id'])) {
                $storage->deleteSimulation($_GET['id']);
                echo '<script>alert("Simulation deleted successfully"); window.location.href="built.php";</script>';
            }
            break;
        default:
            showForm();
    }
} elseif($_SERVER['REQUEST_METHOD']==='POST'){
    $tab = $_POST['tab'] ?? 'basic';
    $plant = $_POST['plant'] ?? 'Default Plant';
    $year = $_POST['year'] ?? date('Y');
    $month = $_POST['month'] ?? date('m');

    if($tab == 'basic') {
        $duration = $_POST['duration'] ?? 1;
        $endMonth = $_POST['endMonth'] ?? $month;
        
        $result=$controller->simulate($_POST['type'],$_POST['availableTime'],$_POST['demand'],
            $_POST['cycleTime'],$_POST['efficiency'],$_POST['stations'],$_POST['oee'],
            $_POST['spm'],$_POST['strokePerUnit'],$duration);

        // Save simulation data
        $simulationData = [
            'plant' => $plant,
            'year' => $year,
            'month' => $month,
            'end_month' => $endMonth,
            'duration' => $duration,
            'type' => $_POST['type'],
            'results' => $result,
            'parameters' => $_POST
        ];

        // Add POST parameters to simulation data
        $simulationData['availableTime'] = $_POST['availableTime'];
        $simulationData['demand'] = $_POST['demand'];
        $simulationData['cycleTime'] = $_POST['cycleTime'];
        $simulationData['efficiency'] = $_POST['efficiency'];
        $simulationData['stations'] = $_POST['stations'];
        $simulationData['oee'] = $_POST['oee'];
        $simulationData['spm'] = $_POST['spm'] ?? null;
        $simulationData['strokePerUnit'] = $_POST['strokePerUnit'] ?? 1;

        $storage->saveSimulation($simulationData);

        showForm();showResult($result);
    } else {
        // TPS Analysis
        $tpsData = [];

        switch($tab) {
            case 'waste':
                $tpsData['waste'] = [
                    'overproduction' => $_POST['waste_overproduction'] ?? 0,
                    'waiting' => $_POST['waste_waiting'] ?? 0,
                    'transportation' => $_POST['waste_transportation'] ?? 0,
                    'overprocessing' => $_POST['waste_overprocessing'] ?? 0,
                    'inventory' => $_POST['waste_inventory'] ?? 0,
                    'motion' => $_POST['waste_motion'] ?? 0,
                    'defects' => $_POST['waste_defects'] ?? 0
                ];
                break;

            case 'jit':
                $tpsData['jit'] = [
                    'processing_time' => $_POST['jit_processing_time'] ?? 0,
                    'waiting_time' => $_POST['jit_waiting_time'] ?? 0,
                    'transport_time' => $_POST['jit_transport_time'] ?? 0,
                    'daily_demand' => $_POST['jit_daily_demand'] ?? 100,
                    'container_size' => $_POST['jit_container_size'] ?? 10,
                    'safety_stock' => $_POST['jit_safety_stock'] ?? 20,
                    'lead_time_days' => $_POST['jit_lead_time_days'] ?? 2,
                    'cogs' => $_POST['jit_cogs'] ?? 0,
                    'average_inventory' => $_POST['jit_average_inventory'] ?? 0
                ];
                break;

            case 'jidoka':
                $tpsData['jidoka'] = [
                    'total_units' => $_POST['jidoka_total_units'] ?? 100,
                    'good_units' => $_POST['jidoka_good_units'] ?? 95,
                    'defective_units' => $_POST['jidoka_defective_units'] ?? 5,
                    'quality_score' => $_POST['jidoka_quality_score'] ?? 0.95,
                    'efficiency_score' => $_POST['jidoka_efficiency_score'] ?? 0.90
                ];
                break;

            case 'kaizen':
                $tpsData['kaizen'] = [
                    'current_value' => $_POST['kaizen_current_value'] ?? 100,
                    'previous_value' => $_POST['kaizen_previous_value'] ?? 90,
                    'total_suggestions' => $_POST['kaizen_total_suggestions'] ?? 50,
                    'total_employees' => $_POST['kaizen_total_employees'] ?? 20
                ];
                break;

            case 'visual':
                $tpsData['visual_management'] = [
                    'sort' => $_POST['visual_sort'] ?? 4,
                    'set_in_order' => $_POST['visual_set_in_order'] ?? 4,
                    'shine' => $_POST['visual_shine'] ?? 4,
                    'standardize' => $_POST['visual_standardize'] ?? 4,
                    'sustain' => $_POST['visual_sustain'] ?? 4
                ];
                break;

            case 'heijunka':
                $tpsData['heijunka'] = [
                    'daily_demand' => $_POST['heijunka_daily_demand'] ?? 100,
                    'standard_deviation' => $_POST['heijunka_standard_deviation'] ?? 15
                ];
                $tpsData['smed'] = [
                    'current_changeover' => $_POST['smed_current_changeover'] ?? 60,
                    'target_changeover' => $_POST['smed_target_changeover'] ?? 10
                ];
                $tpsData['value_stream'] = [
                    'value_added_time' => $_POST['vsm_value_added_time'] ?? 30,
                    'total_lead_time' => $_POST['vsm_total_lead_time'] ?? 120
                ];
                break;

            case 'problems':
                $whys = [];
                for($i = 1; $i <= 5; $i++) {
                    $whyKey = 'why_'.$i;
                    if(!empty($_POST[$whyKey])) {
                        $whys[] = $_POST[$whyKey];
                    }
                }

                $fishboneCauses = [];
                $fishboneCategories = ['man', 'machine', 'material', 'method', 'environment', 'measurement'];
                foreach($fishboneCategories as $category) {
                    $key = 'fishbone_'.$category;
                    if(!empty($_POST[$key])) {
                        $fishboneCauses[ucfirst($category)] = array_map('trim', explode(',', $_POST[$key]));
                    }
                }

                $tpsData['root_cause'] = [
                    'problem' => $_POST['problem_statement'] ?? '',
                    'whys' => $whys,
                    'fishbone_causes' => $fishboneCauses
                ];
                break;
        }

        // Save TPS simulation data
        $tpsSimulationData = [
            'plant' => $plant,
            'year' => $year,
            'month' => $month,
            'type' => $tab,
            'results' => $tpsData,
            'parameters' => $_POST
        ];
        $storage->saveSimulation($tpsSimulationData);

        $tpsResults = $controller->simulateTPS($tpsData);
        showForm();showTPSDashboard($controller, $tpsResults);showTPSResult($tpsResults, $tab);
    }
}else{showForm();}
?>
