<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\ReportService;
use Cake\TestSuite\TestCase;

/**
 * Tests sibling-group handling in first-on-waitlist assignments.
 */
class ReportServiceSiblingWaitlistTest extends TestCase
{
    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Organizations',
        'app.Users',
        'app.Schedules',
        'app.Children',
        'app.SiblingGroups',
    ];

    /**
     * Test that only the first sibling represents the group, once per group member.
     *
     * @return void
     */
    public function testFirstSiblingRepresentsSiblingGroupInRotation(): void
    {
        $scheduleId = $this->createScheduleWithSiblingGroup();
        $service = new ReportService();

        $result = $service->generateReportData($scheduleId, 11);

        $firstOnWaitlistNames = [];
        foreach ($result['days'] as $day) {
            $firstOnWaitlistNames[] = $day['firstOnWaitlistChild'] ? $day['firstOnWaitlistChild']['child']->name : null;
        }

        $this->assertSame([
            'Levin',
            'Lene',
            'Cornell',
            'Ben',
            'Eleutherius',
            'Alis',
            'Nahla',
            'Ezra',
            'Noah',
            'Nahla',
            'Hava',
        ], $firstOnWaitlistNames);
        $this->assertNotContains('Ziya', $firstOnWaitlistNames);

        // Balanced distribution: every single child exactly once, the sibling
        // group exactly twice in proportion to its two members
        $counts = array_count_values(array_filter($firstOnWaitlistNames));
        foreach ($counts as $name => $count) {
            $this->assertSame($name === 'Nahla' ? 2 : 1, $count, $name . ' should be first proportionally often');
        }

        // A first-on-waitlist child must never be assigned to that day already
        foreach ($result['days'] as $day) {
            if (!$day['firstOnWaitlistChild']) {
                continue;
            }
            $dayChildIds = array_map(function($c) {
                return $c['child']->id;
            }, $day['children']);
            $this->assertNotContains($day['firstOnWaitlistChild']['child']->id, $dayChildIds);
        }

        $waitlistDisplayNames = [];
        foreach ($result['waitlistDisplay'] as $entry) {
            $waitlistDisplayNames[] = $entry['child']->name;
        }
        $this->assertSame([
            'Alis',
            'Ben',
            'Hava',
            'Ezra',
            'Nahla',
            'Ziya',
            'Lene',
            'Noah',
            'Eleutherius',
            'Levin',
            'Cornell',
        ], $waitlistDisplayNames);

        $nahlaEntry = $result['waitlistDisplay'][4];
        $ziyaEntry = $result['waitlistDisplay'][5];
        $this->assertSame(1, $nahlaEntry['sibling_group_position']);
        $this->assertSame(2, $nahlaEntry['sibling_group_size']);
        $this->assertSame(2, $ziyaEntry['sibling_group_position']);

        $nahlaDays = array_filter($result['days'], function($day) {
            return $day['firstOnWaitlistChild'] && $day['firstOnWaitlistChild']['child']->name === 'Nahla';
        });
        $this->assertNotEmpty($nahlaDays);
        foreach ($nahlaDays as $day) {
            $this->assertSame('Nahla and Ziya', $day['firstOnWaitlistChild']['sibling_group_label']);
        }
        $havaDays = array_filter($result['days'], function($day) {
            return $day['firstOnWaitlistChild'] && $day['firstOnWaitlistChild']['child']->name === 'Hava';
        });
        foreach ($havaDays as $day) {
            $this->assertNull($day['firstOnWaitlistChild']['sibling_group_label']);
        }
    }

    /**
     * Create a schedule matching the reported sibling-group distribution case.
     *
     * @return int Schedule ID
     */
    private function createScheduleWithSiblingGroup(): int
    {
        $schedulesTable = $this->getTableLocator()->get('Schedules');
        $schedule = $schedulesTable->newEntity([
            'organization_id' => 1,
            'user_id' => 1,
            'title' => 'Sibling Rotation Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 11,
            'capacity_per_day' => 9,
            'state' => 'draft',
            'animal_names_sequence' => '',
        ]);
        if (!$schedulesTable->save($schedule)) {
            $this->fail('Could not save schedule: ' . print_r($schedule->getErrors(), true));
        }

        $siblingGroupsTable = $this->getTableLocator()->get('SiblingGroups');
        $siblingGroup = $siblingGroupsTable->newEntity([
            'organization_id' => 1,
            'label' => 'Nahla and Ziya',
        ]);
        if (!$siblingGroupsTable->save($siblingGroup)) {
            $this->fail('Could not save sibling group: ' . print_r($siblingGroup->getErrors(), true));
        }

        $children = [
            ['name' => 'Alis', 'organization_order' => 1, 'waitlist_order' => 1, 'sibling_group_id' => null, 'is_integrative' => true],
            ['name' => 'Ben', 'organization_order' => 2, 'waitlist_order' => 2, 'sibling_group_id' => null, 'is_integrative' => false],
            ['name' => 'Hava', 'organization_order' => 6, 'waitlist_order' => 3, 'sibling_group_id' => null, 'is_integrative' => false],
            ['name' => 'Ezra', 'organization_order' => 5, 'waitlist_order' => 4, 'sibling_group_id' => null, 'is_integrative' => true],
            ['name' => 'Nahla', 'organization_order' => 7, 'waitlist_order' => 5, 'sibling_group_id' => $siblingGroup->id, 'is_integrative' => false],
            ['name' => 'Ziya', 'organization_order' => 11, 'waitlist_order' => 6, 'sibling_group_id' => $siblingGroup->id, 'is_integrative' => false],
            ['name' => 'Lene', 'organization_order' => 8, 'waitlist_order' => 7, 'sibling_group_id' => null, 'is_integrative' => false],
            ['name' => 'Noah', 'organization_order' => 9, 'waitlist_order' => 8, 'sibling_group_id' => null, 'is_integrative' => false],
            ['name' => 'Eleutherius', 'organization_order' => 4, 'waitlist_order' => 9, 'sibling_group_id' => null, 'is_integrative' => false],
            ['name' => 'Levin', 'organization_order' => 10, 'waitlist_order' => 10, 'sibling_group_id' => null, 'is_integrative' => true],
            ['name' => 'Cornell', 'organization_order' => 3, 'waitlist_order' => 11, 'sibling_group_id' => null, 'is_integrative' => false],
        ];

        $childrenTable = $this->getTableLocator()->get('Children');
        foreach ($children as $childData) {
            $child = $childrenTable->newEntity($childData + [
                'organization_id' => 1,
                'schedule_id' => $schedule->id,
                'is_active' => true,
            ]);
            if (!$childrenTable->save($child)) {
                $this->fail('Could not save child ' . $childData['name'] . ': ' . print_r($child->getErrors(), true));
            }
        }

        return $schedule->id;
    }
}
