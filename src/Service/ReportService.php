<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\TableRegistry;

/**
 * Report Service
 * 
 * Generates Ausfallplan (substitute plan) reports.
 * Handles sibling groups as atomic units and respects waitlist ordering.
 */
class ReportService
{
    /**
     * Animal names for days (German)
     */
    private const ANIMAL_NAMES = [
        'de' => [
            'A'=>['Ameisen', 'Aale'],
            'B'=>['Bienen', 'Biber'],
            'C'=>['Chamäleon'],
            'D'=>['Dachse', 'Dorsch'],
            'E'=>['Esel', 'Emu'],
            'F'=>['Fisch', 'Floh'],
            'G'=>['Gnu', 'Giraffen'],
            'H'=>['Hirsche', 'Hunde'],
            'I'=>['Insekten', 'Igel'],
            'J'=>['Jaguar'],
            'K'=>['Kamele', 'Kuh'],
            'L'=>['Luchse', 'Lurch'],
            'M'=>['Marabu', 'Mandril'],
            'N'=>['Nashörner', 'Nielpferd'],
            'O'=>['Ochsen'],
            'P'=>['Papageien', 'Pinguin'],
            'Q'=>['Quallen'],
            'R'=>['Rochen', 'Ratten'],
            'S'=>['Schlangen', 'Schildkröten'],
            'T'=>['Tiger', 'Tupan'],
            'U'=>['Uferschnepfen', 'Uhu'],
            'V'=>['Vögel'],
            'W'=>['Wale', 'Wildschwein'],
            'X'=>['Xerus'],
            'Y'=>['Yaks'],
            'Z'=>['Zilpzalp', 'Zebra']
        ],
        'en' => [
            'A'=>['Ant', 'Anteater'],
            'B'=>['Bees', 'Beaver', 'Bear'],
            'C'=>['Chameleon', 'Chicken'],
            'D'=>['Deer', 'Dog'],
            'E'=>['Elephant', 'Emu'],
            'F'=>['Fish', 'Frog'],
            'G'=>['Giraffes', 'Goats'],
            'H'=>['Horse', 'Hedgehog'],
            'I'=>['Insects', 'Iguanas'],
            'J'=>['Jaguars', 'Jellyfish'],
            'K'=>['Kangaroos'],
            'L'=>['Lions', 'Lizard'],
            'M'=>['Monkey', 'Mandril'],
            'N'=>['Narwhals'],
            'O'=>['Oxen'],
            'P'=>['Parrot', 'Penguin'],
            'Q'=>['Quails'],
            'R'=>['Rats', 'Raccoons'],
            'S'=>['Snake', 'Spider'],
            'T'=>['Tigers', 'Tupans', 'Turtles'],
            'U'=>['Uguis'],
            'V'=>['Vultures'],
            'W'=>['Whales'],
            'X'=>['Xerus'],
            'Y'=>['Yaks'],
            'Z'=>['Zebra']
        ]
    ];

    /**
     * Generate a shuffled animal names sequence for a schedule
     * 
     * @param string $locale Locale code (de, en)
     * @return array Shuffled animal names by letter
     */
    public function generateAnimalNamesSequence(string $locale = 'de'): array
    {
        $names = self::ANIMAL_NAMES[$locale] ?? self::ANIMAL_NAMES['de'];
        $shuffled = [];
        
        foreach ($names as $letter => $animals) {
            // Shuffle animals for this letter
            $shuffledAnimals = $animals;
            shuffle($shuffledAnimals);
            $shuffled[$letter] = $shuffledAnimals;
        }
        
        return $shuffled;
    }

    /**
     * Get animal name for a specific day index
     * 
     * @param array $sequence Animal names sequence
     * @param int $dayIndex Day index (0-based)
     * @return string Animal name
     */
    public function getAnimalNameForDay(array $sequence, int $dayIndex): string
    {
        $letters = array_keys($sequence);
        $letterCount = count($letters);
        
        // Determine which letter and which animal within that letter
        $letterIndex = $dayIndex % $letterCount;
        $animalIndex = (int)floor($dayIndex / $letterCount);
        
        $letter = $letters[$letterIndex];
        $animals = $sequence[$letter];
        
        // If we need more animals than available, cycle through
        $animalIndex = $animalIndex % count($animals);
        
        return $animals[$animalIndex];
    }

    /**
     * Generate report data for a schedule
     *
     * @param int $scheduleId Schedule ID
     * @param int $daysCount Number of days to generate
     * @return array Report data structure
     */
    public function generateReportData(int $scheduleId, int $daysCount, string $locale = 'de'): array
    {
        $schedulesTable = TableRegistry::getTableLocator()->get('Schedules');
        
        // Load schedule
        $schedule = $schedulesTable->get($scheduleId, contain: ['Organizations']);

        // Get sorted children by organization_order
        $sortedChildren = $this->getSortedChildrenByOrganizationOrder($scheduleId);

        // A configured seed shuffles the child units reproducibly, so the same
        // seed always produces the same plan arrangement
        $seededOrder = $schedule->shuffle_seed !== null && count($sortedChildren) > 1;
        if ($seededOrder) {
            mt_srand((int)$schedule->shuffle_seed);
            shuffle($sortedChildren);
        }
        $assignmentSeed = (int)($schedule->shuffle_seed ?? 0);
        
        // Get waitlist children for display
        // Only children with organization_order (exclude children without org_order)
        $childrenTable = TableRegistry::getTableLocator()->get('Children');
        $waitlist = $childrenTable->find()
            ->where([
                'schedule_id' => $scheduleId,
                'waitlist_order IS NOT' => null,
                'organization_order IS NOT' => null
            ])
            ->orderBy(['waitlist_order' => 'ASC'])
            ->all()
            ->toArray();

        // Get animal names sequence from schedule, or generate default
        $animalNamesSequence = null;
        
        if ($schedule->animal_names_sequence) {
            $sequences = @unserialize($schedule->animal_names_sequence);
            if (is_array($sequences)) {
                // New format: ['de' => [...], 'en' => [...]]
                if (isset($sequences[$locale])) {
                    $animalNamesSequence = $sequences[$locale];
                } elseif (isset($sequences['de'])) {
                    // Fallback to German if preferred locale not available
                    $animalNamesSequence = $sequences['de'];
                }
            } else {
                // Old format: direct array (backward compatibility)
                $animalNamesSequence = $sequences;
            }
        }
        
        if (!$animalNamesSequence) {
            // Fallback to default for specified locale
            $animalNamesSequence = self::ANIMAL_NAMES[$locale] ?? self::ANIMAL_NAMES['de'];
        }

        // Generate day boxes using sorted children with sibling logic
        $days = $this->generateDaysWithSiblings($daysCount, $sortedChildren, $schedule->capacity_per_day ?? 9, $animalNamesSequence, $assignmentSeed);

        $waitlistChildData = [];
        foreach ($waitlist as $child) {
            $waitlistChildData[] = [
                'child' => $child,
                'is_integrative' => $child->is_integrative,
                'sibling_group_id' => $child->sibling_group_id,
            ];
        }

        $waitlistDisplay = $this->buildWaitlistDisplayEntries($waitlistChildData);

        // Find "always at end" children - those with schedule_id but NO waitlist_order
        $alwaysAtEnd = $this->getAssignedChildren($scheduleId);

        // Calculate statistics
        $childStats = $this->calculateChildStats($sortedChildren, $days);

        return [
            'schedule' => $schedule,
            'days' => $days,
            'waitlist' => $waitlist,
            'waitlistDisplay' => $waitlistDisplay,
            'alwaysAtEnd' => $alwaysAtEnd,
            'daysCount' => $daysCount,
            'childStats' => $childStats,
        ];
    }

    /**
     * Get sorted children by organization_order
     * Groups siblings together, respects organization_order from children table
     * Children with organization_order = NULL are excluded from report
     *
     * @param int $scheduleId
     * @return array Array of child units (singles or sibling groups)
     */
    private function getSortedChildrenByOrganizationOrder(int $scheduleId): array
    {
        $childrenTable = TableRegistry::getTableLocator()->get('Children');
        
        // Get all children with organization_order (NOT NULL) for this schedule
        $children = $childrenTable->find()
            ->where([
                'schedule_id' => $scheduleId,
                'organization_order IS NOT' => null
            ])
            ->contain(['SiblingGroups'])
            ->orderBy(['organization_order' => 'ASC'])
            ->all()
            ->toArray();

        if (empty($children)) {
            return [];
        }

        return $this->groupChildrenIntoUnits($children);
    }

    /**
     * Group children into units (singles or sibling groups)
     * 
     * @param array $children Array of child entities
     * @return array Array of child units
     */
    private function groupChildrenIntoUnits(array $children): array
    {
        // Create a map for quick access
        $childrenMap = [];
        foreach ($children as $child) {
            $childrenMap[$child->id] = $child;
        }

        // Group by sibling_group_id
        $processedIds = [];
        $result = [];

        foreach ($children as $child) {
            $childId = $child->id;
            
            if (in_array($childId, $processedIds)) {
                continue;
            }

            $child = $childrenMap[$childId] ?? null;
            if (!$child) {
                continue;
            }

            if ($child->sibling_group_id) {
                // Find all siblings
                $siblings = [];
                foreach ($children as $potentialSibling) {
                    if ($potentialSibling->sibling_group_id === $child->sibling_group_id) {
                        $siblings[] = [
                            'child' => $potentialSibling,
                            'is_integrative' => $potentialSibling->is_integrative,
                        ];
                        $processedIds[] = $potentialSibling->id;
                    }
                }

                // Add sibling group as ONE unit in round-robin
                // All siblings come together on same days
                $result[] = [
                    'type' => 'sibling_group',
                    'sibling_group_id' => $child->sibling_group_id,
                    'siblings' => $siblings,
                    'total_capacity' => $this->calculateSiblingGroupCapacity($siblings),
                ];
            } else {
                // Single child
                $result[] = [
                    'type' => 'single',
                    'child' => $child,
                    'is_integrative' => $child->is_integrative,
                    'capacity' => $child->is_integrative ? 2 : 1,
                ];
                $processedIds[] = $childId;
            }
        }

        return $result;
    }

    /**
     * Calculate total capacity for a sibling group
     */
    private function calculateSiblingGroupCapacity(array $siblings): int
    {
        $total = 0;
        foreach ($siblings as $sibling) {
            $total += $sibling['is_integrative'] ? 2 : 1;
        }
        return $total;
    }

    /**
     * Generate days with sibling logic
     * Siblings are always together or not at all
     * 
     * @param int $daysCount Number of days to generate
     * @param array $childUnits Child units (singles or sibling groups)
     * @param int $capacity Capacity per day
     * @param array $animalNamesSequence Animal names sequence by letter
     * @return array Days with children and animal names
     */
    private function generateDaysWithSiblings(int $daysCount, array $childUnits, int $capacity, array $animalNamesSequence, int $assignmentSeed = 0): array
    {
        $days = [];
        $currentIndex = 0;
        
        // Build flat list of individual children for firstOnWaitlist round-robin
        // Flatten sibling groups into individual children
        $waitlistChildren = [];
        foreach ($childUnits as $unit) {
            if ($unit['type'] === 'sibling_group') {
                // Add each sibling individually
                foreach ($unit['siblings'] as $sib) {
                    if ($sib['child']->waitlist_order !== null) {
                        $siblingGroupLabel = $sib['child']->sibling_group->label ?? null;
                        $waitlistChildren[] = [
                            'child' => $sib['child'],
                            'is_integrative' => $sib['is_integrative'],
                            'sibling_group_id' => $sib['child']->sibling_group_id,
                            'sibling_group_label' => $siblingGroupLabel,
                            'display_name' => $siblingGroupLabel ?: $sib['child']->name,
                        ];
                    }
                }
            } else {
                // Single child
                if ($unit['child']->waitlist_order !== null) {
                    $waitlistChildren[] = [
                        'child' => $unit['child'],
                        'is_integrative' => $unit['is_integrative'],
                        'sibling_group_id' => $unit['child']->sibling_group_id,
                        'sibling_group_label' => null,
                        'display_name' => $unit['child']->name,
                    ];
                }
            }
        }
        
        // Sort by waitlist_order ASC
        usort($waitlistChildren, function($a, $b) {
            return $a['child']->waitlist_order <=> $b['child']->waitlist_order;
        });
        
        // STEP 1: Generate days with children (without firstOnWaitlist yet)
        // Use proper round-robin with overflow queue
        $overflowQueue = []; // Units that didn't fit in previous day
        
        for ($i = 0; $i < $daysCount; $i++) {
            // Get animal name from sequence
            $animalName = $this->getAnimalNameForDay($animalNamesSequence, $i);
            
            $dayChildren = [];
            $countingSum = 0;
            $newOverflowQueue = [];
            
            // First, try to add units from overflow queue
            foreach ($overflowQueue as $unit) {
                if ($this->isUnitInDay($unit, $dayChildren)) {
                    continue; // Already in day
                }
                
                $unitCapacity = $this->getUnitCapacity($unit);
                if ($countingSum + $unitCapacity <= $capacity) {
                    $dayChildren = array_merge($dayChildren, $this->expandUnitToChildren($unit));
                    $countingSum += $unitCapacity;
                } else {
                    $newOverflowQueue[] = $unit; // Still doesn't fit, keep in overflow
                }
            }
            
            // Then, continue with normal round-robin
            $attempts = 0;
            $maxAttempts = count($childUnits) * 2;
            $triedUnitsThisDay = []; // Track which units we already tried this day
            
            while ($countingSum < $capacity && $attempts < $maxAttempts && !empty($childUnits)) {
                $unitIndex = $currentIndex % count($childUnits);
                $unit = $childUnits[$unitIndex];
                $currentIndex++;
                $attempts++;
                
                // Skip if already tried this unit today
                $unitKey = $this->getUnitKey($unit);
                if (isset($triedUnitsThisDay[$unitKey])) {
                    continue;
                }
                $triedUnitsThisDay[$unitKey] = true;
                
                // Skip if already in day
                if ($this->isUnitInDay($unit, $dayChildren)) {
                    continue;
                }
                
                $unitCapacity = $this->getUnitCapacity($unit);
                
                if ($countingSum + $unitCapacity <= $capacity) {
                    $dayChildren = array_merge($dayChildren, $this->expandUnitToChildren($unit));
                    $countingSum += $unitCapacity;
                } else {
                    // Doesn't fit - add to overflow queue for next day
                    if (!in_array($unit, $newOverflowQueue, true)) {
                        $newOverflowQueue[] = $unit;
                    }
                }
            }
            
            // FILL UP: If day is not full yet, continue with more children
            // Reset tried units and continue filling until capacity is reached
            if ($countingSum < $capacity && !empty($childUnits)) {
                $fillAttempts = 0;
                $maxFillAttempts = count($childUnits) * 10; // Allow more attempts for filling
                
                while ($countingSum < $capacity && $fillAttempts < $maxFillAttempts) {
                    $unitIndex = $currentIndex % count($childUnits);
                    $unit = $childUnits[$unitIndex];
                    $currentIndex++;
                    $fillAttempts++;
                    
                    $unitCapacity = $this->getUnitCapacity($unit);
                    
                    // Try to add if it fits (allow duplicates now to fill up)
                    if ($countingSum + $unitCapacity <= $capacity) {
                        $dayChildren = array_merge($dayChildren, $this->expandUnitToChildren($unit));
                        $countingSum += $unitCapacity;
                    }
                }
            }
            
            $overflowQueue = $newOverflowQueue;
            
            $days[] = [
                'number' => $i + 1,
                'animalName' => $animalName,
                'title' => sprintf('%s-'.__('Day') . ' %d', $animalName, $i + 1),
                'children' => $dayChildren,
                'firstOnWaitlistChild' => null, // Will be filled in step 2
                'countingChildrenSum' => $countingSum,
                'debugLog' => [],
            ];
        }
        
        // STEP 2: Generate firstOnWaitlist assignments
        $assignments = $this->generateFirstOnWaitlistAssignments(
            $daysCount,
            $days,
            $waitlistChildren,
            $assignmentSeed
        );
        
        // Apply assignments to days
        foreach ($days as $i => $day) {
            $days[$i]['firstOnWaitlistChild'] = $assignments[$i] ?? null;
        }
        
        return $days;
    }

    /**
     * Get capacity requirement for a unit
     */
    private function getUnitCapacity(array $unit): int
    {
        if ($unit['type'] === 'sibling_group') {
            return $unit['total_capacity'];
        }
        return $unit['capacity'];
    }

    /**
     * Expand unit to children array for day display
     */
    private function expandUnitToChildren(array $unit): array
    {
        if ($unit['type'] === 'sibling_group') {
            return $unit['siblings'];
        }
        return [[
            'child' => $unit['child'],
            'is_integrative' => $unit['is_integrative'],
        ]];
    }

    /**
     * Get unique key for a unit (for tracking)
     */
    private function getUnitKey(array $unit): string
    {
        if ($unit['type'] === 'sibling_group') {
            return 'sibling_' . $unit['sibling_group_id'];
        } else {
            return 'single_' . $unit['child']->id;
        }
    }

    /**
     * Check if unit is already in day
     */
    private function isUnitInDay(array $unit, array $dayChildren): bool
    {
        if ($unit['type'] === 'sibling_group') {
            // Check if ANY sibling is in day
            foreach ($unit['siblings'] as $sibling) {
                foreach ($dayChildren as $dc) {
                    if ($dc['child']->id === $sibling['child']->id) {
                        return true;
                    }
                }
            }
        } else {
            // Check single child
            foreach ($dayChildren as $dc) {
                if ($dc['child']->id === $unit['child']->id) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Get children for "always at end" section
     * 
     * Finds children assigned to schedule (schedule_id set) but not on waitlist (waitlist_order = NULL)
     */
    private function getAssignedChildren(int $scheduleId): array
    {
        $childrenTable = TableRegistry::getTableLocator()->get('Children');
        
        // Find children assigned to schedule but NOT on waitlist
        $children = $childrenTable->find()
            ->where([
                'schedule_id' => $scheduleId,
                'waitlist_order IS' => null  // NOT on waitlist
            ])
            ->all()
            ->toArray();
        
        // Format for compatibility with findAlwaysAtEndChildren
        $result = [];
        foreach ($children as $child) {
            $result[] = [
                'child' => $child,
                'weight' => $child->is_integrative ? 2 : 1
            ];
        }
        
        return $result;
    }

    /**
     * Find "always at end" children
     */
    private function findAlwaysAtEndChildren(array $allChildren, array $sortedUnits): array
    {
        $sortedChildIds = [];
        foreach ($sortedUnits as $unit) {
            if ($unit['type'] === 'sibling_group') {
                foreach ($unit['siblings'] as $sibling) {
                    $sortedChildIds[] = $sibling['child']->id;
                }
            } else {
                $sortedChildIds[] = $unit['child']->id;
            }
        }

        return array_filter($allChildren, function ($child) use ($sortedChildIds) {
            return !in_array($child['child']->id, $sortedChildIds);
        });
    }

    /**
     * Calculate child statistics
     */
    private function calculateChildStats(array $sortedUnits, array $days): array
    {
        $stats = [];
        
        // Initialize for all children
        foreach ($sortedUnits as $unit) {
            if ($unit['type'] === 'sibling_group') {
                foreach ($unit['siblings'] as $sibling) {
                    $stats[$sibling['child']->id] = ['daysCount' => 0, 'firstOnWaitlistCount' => 0];
                }
            } else {
                $stats[$unit['child']->id] = ['daysCount' => 0, 'firstOnWaitlistCount' => 0];
            }
        }
        
        // Count appearances
        foreach ($days as $day) {
            if (isset($day['children'])) {
                foreach ($day['children'] as $childData) {
                    $childId = $childData['child']->id;
                    if (isset($stats[$childId])) {
                        $stats[$childId]['daysCount']++;
                    }
                }
            }
            
            if (isset($day['firstOnWaitlistChild']) && $day['firstOnWaitlistChild']) {
                $firstOnWaitlistChildId = $day['firstOnWaitlistChild']['child']->id;
                if (isset($stats[$firstOnWaitlistChildId])) {
                    $stats[$firstOnWaitlistChildId]['firstOnWaitlistCount']++;
                }
            }
        }
        
        return $stats;
    }

    /**
     * Generate firstOnWaitlist assignments in waitlist order
     *
     * Children that cannot be used because they are already assigned to the day
     * are deferred and get priority on the following days. Sibling groups are
     * represented by their first child once per group member.
     *
     * @param int $daysCount Number of days
     * @param array $days Array of days with children
     * @param array $waitlistChildren Flat list of waitlist children
     * @return array Array of firstOnWaitlistChild for each day
     */
    private function generateFirstOnWaitlistAssignments(
        int $daysCount,
        array $days,
        array $waitlistChildren,
        int $assignmentSeed = 0
    ): array {
        // Candidates in waitlist order: singles weigh 1, the first sibling of a
        // group represents the whole group and weighs the group size
        $candidates = [];
        foreach ($this->buildWaitlistDisplayEntries($waitlistChildren) as $entry) {
            if ($entry['sibling_group_id'] && $entry['sibling_group_position'] !== 1) {
                continue;
            }
            $candidates[] = [
                'child_id' => $entry['child']->id,
                'weight' => max(1, $entry['sibling_group_size']),
            ];
        }

        // A single greedy pass is short-sighted, so several passes with different
        // tie-breaking randomness are simulated and the best balanced one wins
        $bestAssignments = null;
        $bestScore = null;
        for ($attempt = 0; $attempt < 50; $attempt++) {
            mt_srand($assignmentSeed * 1000 + $attempt + 1);
            $assignments = [];
            $counts = array_fill(0, count($candidates), 0);

            for ($i = 0; $i < $daysCount; $i++) {
                $dayChildren = $days[$i]['children'] ?? [];
                $selectedIndex = null;
                $bestIndices = [];
                $bestLeft = null;
                $bestRight = null;
                foreach ($candidates as $index => $candidate) {
                    if ($this->isChildInDay($candidate['child_id'], $dayChildren)) {
                        continue;
                    }
                    if ($bestIndices === []) {
                        $bestIndices = [$index];
                        $bestLeft = $counts[$index];
                        $bestRight = $candidate['weight'];
                        continue;
                    }
                    $left = $counts[$index] * $bestRight;
                    $right = $bestLeft * $candidate['weight'];
                    if ($left < $right) {
                        $bestIndices = [$index];
                        $bestLeft = $counts[$index];
                        $bestRight = $candidate['weight'];
                    } elseif ($left === $right) {
                        $bestIndices[] = $index;
                    }
                }

                if ($bestIndices !== []) {
                    $selectedIndex = $bestIndices[mt_rand(0, count($bestIndices) - 1)];
                    $counts[$selectedIndex]++;
                }
                $assignments[] = $selectedIndex;
            }

            // Score by squared deviation from the proportional target count
            $totalPicks = array_sum($counts);
            $totalWeight = 0;
            foreach ($candidates as $candidate) {
                $totalWeight += $candidate['weight'];
            }
            $score = 0.0;
            if ($totalPicks > 0 && $totalWeight > 0) {
                foreach ($candidates as $index => $candidate) {
                    $expected = $totalPicks * $candidate['weight'] / $totalWeight;
                    $deviation = $counts[$index] - $expected;
                    $score += $deviation * $deviation;
                }
            }

            if ($bestScore === null || $score < $bestScore) {
                $bestScore = $score;
                $bestAssignments = $assignments;
            }
        }

        return array_map(function($selectedIndex) use ($candidates, $waitlistChildren) {
            if ($selectedIndex === null) {
                return null;
            }
            return $this->findWaitlistChildById($waitlistChildren, $candidates[$selectedIndex]['child_id']);
        }, $bestAssignments ?? []);
    }

    /**
     * Build the effective first-on-waitlist rotation
     *
     * @param array $waitlistChildren Flat list of waitlist children ordered by waitlist_order
     * @return array List of child IDs in rotation order
     */
    private function buildFirstOnWaitlistRotation(array $waitlistChildren): array
    {
        $rotation = [];
        foreach ($this->buildWaitlistDisplayEntries($waitlistChildren) as $entry) {
            if (!$entry['sibling_group_id']) {
                $rotation[] = $entry['child']->id;
            } elseif ($entry['sibling_group_position'] === 1) {
                for ($slot = 0; $slot < $entry['sibling_group_size']; $slot++) {
                    $rotation[] = $entry['child']->id;
                }
            }
        }

        return $rotation;
    }

    /**
     * Build display entries for the effective waitlist rotation
     *
     * @param array $waitlistChildren Flat list of waitlist children ordered by waitlist_order
     * @return array Display entries with sibling-group metadata
     */
    private function buildWaitlistDisplayEntries(array $waitlistChildren): array
    {
        $childrenBySiblingGroup = [];
        foreach ($waitlistChildren as $childData) {
            $siblingGroupId = $childData['sibling_group_id'];
            if ($siblingGroupId) {
                if (!isset($childrenBySiblingGroup[$siblingGroupId])) {
                    $childrenBySiblingGroup[$siblingGroupId] = [];
                }
                $childrenBySiblingGroup[$siblingGroupId][] = $childData;
            }
        }

        $entries = [];
        $processedSiblingGroups = [];
        foreach ($waitlistChildren as $childData) {
            $siblingGroupId = $childData['sibling_group_id'];
            if (!$siblingGroupId) {
                $entries[] = [
                    'child' => $childData['child'],
                    'sibling_group_id' => null,
                    'sibling_group_size' => 1,
                    'sibling_group_position' => 0,
                    'sibling_group_members' => [],
                ];
                continue;
            }

            if (isset($processedSiblingGroups[$siblingGroupId])) {
                continue;
            }
            $processedSiblingGroups[$siblingGroupId] = true;

            $groupMembers = $childrenBySiblingGroup[$siblingGroupId];
            $memberNames = [];
            foreach ($groupMembers as $member) {
                $memberNames[] = $member['child']->name;
            }

            $groupSize = count($groupMembers);
            foreach ($groupMembers as $index => $member) {
                $entries[] = [
                    'child' => $member['child'],
                    'sibling_group_id' => $siblingGroupId,
                    'sibling_group_size' => $groupSize,
                    'sibling_group_position' => $index + 1,
                    'sibling_group_members' => $memberNames,
                ];
            }
        }

        return $entries;
    }

    /**
     * Find waitlist child data by child ID
     *
     * @param array $waitlistChildren Flat list of waitlist children
     * @param int $childId Child ID
     * @return array|null Waitlist child data
     */
    private function findWaitlistChildById(array $waitlistChildren, int $childId): ?array
    {
        foreach ($waitlistChildren as $childData) {
            if ((int)$childData['child']->id === $childId) {
                return $childData;
            }
        }

        return null;
    }

    /**
     * Check whether a child is already assigned to a day
     *
     * @param int $childId Child ID
     * @param array $dayChildren Children assigned to the day
     * @return bool True when the child is assigned to the day
     */
    private function isChildInDay(int $childId, array $dayChildren): bool
    {
        foreach ($dayChildren as $dayChild) {
            if ((int)$dayChild['child']->id === $childId) {
                return true;
            }
        }

        return false;
    }

}
