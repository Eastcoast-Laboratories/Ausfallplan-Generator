<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\ReportService;
use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Tests the configurable shuffle seed for the plan arrangement in schedule settings.
 */
class ScheduleShuffleSeedTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var list<string>
     */
    protected array $fixtures = [
        'app.Organizations',
        'app.Users',
        'app.OrganizationUsers',
        'app.Schedules',
        'app.Children',
        'app.SiblingGroups',
    ];

    /**
     * setUp method
     *
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->enableCsrfToken();
        $this->enableSecurityToken();
    }

    /**
     * The seed can be edited through the schedule settings form.
     *
     * @return void
     */
    public function testEditPersistsShuffleSeed(): void
    {
        $user = $this->createAndLoginUser('seed-edit@test.com');
        $schedule = $this->createSchedule($user->id);

        $this->get('/schedules/edit/' . $schedule->id);
        $this->assertResponseOk();
        $this->assertResponseContains('name="shuffle_seed"');

        $this->post('/schedules/edit/' . $schedule->id, [
            'title' => 'Shuffle Seed Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'shuffle_seed' => '42',
        ]);

        $this->assertRedirect(['controller' => 'Schedules', 'action' => 'view', $schedule->id]);

        $schedules = $this->getTableLocator()->get('Schedules');
        $this->assertSame(42, (int)$schedules->get($schedule->id)->shuffle_seed);
    }

    /**
     * The same seed must produce the same day arrangement across report generations.
     *
     * @return void
     */
    public function testSameSeedProducesSameArrangement(): void
    {
        $scheduleId = $this->createScheduleWithChildren(42);
        $service = new ReportService();

        $first = $this->arrangementFingerprint($service->generateReportData($scheduleId, 5));
        $second = $this->arrangementFingerprint($service->generateReportData($scheduleId, 5));

        $this->assertSame($first, $second);
    }

    /**
     * Different seeds must produce different day arrangements.
     *
     * @return void
     */
    public function testDifferentSeedsProduceDifferentArrangements(): void
    {
        $service = new ReportService();

        $firstSchedule = $this->createScheduleWithChildren(1);
        $first = $this->arrangementFingerprint($service->generateReportData($firstSchedule, 5));

        $secondSchedule = $this->createScheduleWithChildren(2);
        $second = $this->arrangementFingerprint($service->generateReportData($secondSchedule, 5));

        $this->assertNotSame($first, $second);
    }

    /**
     * Without a seed the arrangement follows the organization order.
     *
     * @return void
     */
    public function testEmptySeedKeepsOrganizationOrder(): void
    {
        $scheduleId = $this->createScheduleWithChildren(null);
        $service = new ReportService();

        $result = $service->generateReportData($scheduleId, 5);
        $firstDayNames = array_map(function($c) {
            return $c['child']->name;
        }, $result['days'][0]['children']);

        $this->assertSame('Alpha', $firstDayNames[0]);
    }

    /**
     * Serialize the day arrangement for comparison.
     *
     * @param array $reportData Report data
     * @return string Fingerprint
     */
    private function arrangementFingerprint(array $reportData): string
    {
        $parts = [];
        foreach ($reportData['days'] as $day) {
            $names = array_map(function($c) {
                return $c['child']->name;
            }, $day['children']);
            $first = $day['firstOnWaitlistChild'] ? $day['firstOnWaitlistChild']['child']->name : '-';
            $parts[] = implode(',', $names) . '>' . $first;
        }

        $waitlistNames = array_map(function($entry) {
            return $entry['child']->name;
        }, $reportData['waitlistDisplay']);

        return implode('|', $parts) . '#' . implode(',', $waitlistNames);
    }

    /**
     * Create a schedule with six ordered children and a seed.
     *
     * @param int|null $seed Shuffle seed
     * @return int Schedule ID
     */
    private function createScheduleWithChildren(?int $seed): int
    {
        $schedulesTable = $this->getTableLocator()->get('Schedules');
        $schedule = $schedulesTable->newEntity([
            'organization_id' => 1,
            'user_id' => 1,
            'title' => 'Seed Arrangement Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 5,
            'capacity_per_day' => 3,
            'state' => 'draft',
            'animal_names_sequence' => '',
            'shuffle_seed' => $seed,
        ]);
        $schedulesTable->save($schedule);

        $childrenTable = $this->getTableLocator()->get('Children');
        $names = ['Alpha', 'Beta', 'Gamma', 'Delta', 'Epsilon', 'Zeta'];
        foreach ($names as $index => $name) {
            $childrenTable->save($childrenTable->newEntity([
                'organization_id' => 1,
                'schedule_id' => $schedule->id,
                'name' => $name,
                'is_active' => true,
                'is_integrative' => false,
                'organization_order' => $index + 1,
                'waitlist_order' => $index + 1,
            ]));
        }

        return $schedule->id;
    }

    /**
     * Create and log in a test user belonging to organization 1.
     *
     * @param string $email User email
     * @return object User entity
     */
    private function createAndLoginUser(string $email): object
    {
        $users = $this->getTableLocator()->get('Users');
        $user = $users->newEntity([
            'email' => $email,
            'password' => '84hbfUb_3dsf',
            'is_system_admin' => false,
            'status' => 'active',
            'email_verified' => 1,
            'approved_at' => new \DateTime(),
        ]);
        $users->save($user);

        $orgUsers = $this->getTableLocator()->get('OrganizationUsers');
        $orgUsers->save($orgUsers->newEntity([
            'organization_id' => 1,
            'user_id' => $user->id,
            'role' => 'org_admin',
            'is_primary' => true,
            'joined_at' => new \DateTime(),
        ]));

        $this->session(['Auth' => $user]);

        return $user;
    }

    /**
     * Create a schedule for shuffle seed tests.
     *
     * @param int $userId User ID
     * @return object Schedule entity
     */
    private function createSchedule(int $userId): object
    {
        $schedules = $this->getTableLocator()->get('Schedules');
        $schedule = $schedules->newEntity([
            'organization_id' => 1,
            'user_id' => $userId,
            'title' => 'Shuffle Seed Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'animal_names_sequence' => '',
        ]);
        $schedules->save($schedule);

        return $schedule;
    }
}
