<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Tests the schedule option that hides assigned children rows in report output.
 */
class SchedulesControllerReportDisplayTest extends TestCase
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
     * Test that the display option can be enabled and disabled through schedule edit.
     *
     * @return void
     */
    public function testEditPersistsShowOnlyFirstWaitlistChild(): void
    {
        $user = $this->createAndLoginUser('report-display-edit@test.com');
        $schedule = $this->createSchedule($user->id, false);

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/edit/' . $schedule->id);
        $this->assertResponseOk();
        $this->assertResponseContains('name="show_only_first_waitlist_child"');

        $this->post('/schedules/edit/' . $schedule->id, [
            'title' => 'Report Display Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'show_only_first_waitlist_child' => '1',
        ]);

        $this->assertRedirect(['controller' => 'Schedules', 'action' => 'view', $schedule->id]);

        $schedules = $this->getTableLocator()->get('Schedules');
        $updated = $schedules->get($schedule->id);
        $this->assertTrue((bool)$updated->show_only_first_waitlist_child);

        $this->post('/schedules/edit/' . $schedule->id, [
            'title' => 'Report Display Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'show_only_first_waitlist_child' => '0',
        ]);

        $this->assertRedirect(['controller' => 'Schedules', 'action' => 'view', $schedule->id]);

        $updated = $schedules->get($schedule->id);
        $this->assertFalse((bool)$updated->show_only_first_waitlist_child);
    }

    /**
     * Test that schedules created through the add form use first-waitlist-only mode by default.
     *
     * @return void
     */
    public function testAddDefaultsToShowOnlyFirstWaitlistChild(): void
    {
        $this->createAndLoginUser('report-display-default@test.com');

        $this->post('/schedules/add', [
            'title' => 'Default Display Mode Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'organization_id' => 1,
        ]);

        $this->assertRedirect();

        $schedules = $this->getTableLocator()->get('Schedules');
        $schedule = $schedules->find()
            ->where(['title' => 'Default Display Mode Schedule'])
            ->first();

        $this->assertNotNull($schedule);
        $this->assertTrue((bool)$schedule->show_only_first_waitlist_child);
    }

    /**
     * Test that assigned children rows are hidden while first-on-waitlist rows remain visible.
     *
     * @return void
     */
    public function testReportHidesAssignedChildrenRowsWhenOptionIsEnabled(): void
    {
        $user = $this->createAndLoginUser('report-display-hidden@test.com');
        $schedule = $this->createSchedule($user->id, true);
        $this->createWaitlistChildren($schedule->id, 12);

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/generate-report/' . $schedule->id);

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();

        $this->assertSame(0, substr_count($body, 'class="child-item"'));
        $this->assertSame(0, substr_count($body, 'class="day-sum"'));
        $this->assertGreaterThan(0, substr_count($body, 'class="firstOnWaitlist-child"'));
        $this->assertStringContainsString('day-box first-waitlist-only', $body);
        $this->assertMatchesRegularExpression('/\.day-box\s*\{[^}]*min-height:\s*0;/', $body);
        $this->assertMatchesRegularExpression('/\.day-box\.first-waitlist-only \.firstOnWaitlist-child\s*\{[^}]*font-size:\s*20px;/', $body);
        $this->assertMatchesRegularExpression('/@media print[\s\S]*\.day-box\.first-waitlist-only \.firstOnWaitlist-child\s*\{[^}]*font-size:\s*18px;/', $body);
        $this->assertStringContainsString('class="explanation" style="grid-column: span 2;"', $body);
        $this->assertMatchesRegularExpression('/\.days-grid\s*\{[^}]*grid-template-columns:\s*repeat\(2, 1fr\)/', $body);
        $this->assertMatchesRegularExpression('/@media print[\s\S]*@page\s*\{\s*size:\s*portrait;/', $body);
        $this->assertMatchesRegularExpression('/@media print[\s\S]*\.days-grid\s*\{[^}]*grid-template-columns:\s*repeat\(2, 1fr\);/', $body);
        $this->assertMatchesRegularExpression('/@media print[\s\S]*\.explanation\s*\{[^}]*grid-column:\s*span 2 !important;/', $body);
        $this->assertStringContainsString('The maximum number of counting children of 4 must not be exceeded', $body);

        $waitlistStart = strpos($body, '<div class="waitlist-box">');
        $waitlistEnd = strpos($body, 'total-counting-children', $waitlistStart);
        $this->assertNotFalse($waitlistStart);
        $this->assertNotFalse($waitlistEnd);
        $waitlistHtml = substr($body, $waitlistStart, $waitlistEnd - $waitlistStart);

        for ($i = 1; $i <= 12; $i++) {
            $this->assertStringContainsString('Display Child ' . $i, $waitlistHtml);
        }
    }

    /**
     * Test that the report waitlist shows sibling groups as repeated first-child entries.
     *
     * @return void
     */
    public function testReportWaitlistDisplaysSiblingGroupRotationEntries(): void
    {
        $user = $this->createAndLoginUser('report-display-siblings@test.com');
        $schedule = $this->createSchedule($user->id, true);

        $siblingGroups = $this->getTableLocator()->get('SiblingGroups');
        $siblingGroup = $siblingGroups->newEntity([
            'organization_id' => 1,
            'label' => 'Nahla and Ziya',
        ]);
        if (!$siblingGroups->save($siblingGroup)) {
            $this->fail('Could not save sibling group: ' . print_r($siblingGroup->getErrors(), true));
        }

        $childrenData = [
            ['name' => 'Single Before', 'waitlist_order' => 1, 'organization_order' => 1, 'sibling_group_id' => null],
            ['name' => 'Nahla', 'waitlist_order' => 2, 'organization_order' => 2, 'sibling_group_id' => $siblingGroup->id],
            ['name' => 'Single Middle', 'waitlist_order' => 3, 'organization_order' => 3, 'sibling_group_id' => null],
            ['name' => 'Ziya', 'waitlist_order' => 4, 'organization_order' => 4, 'sibling_group_id' => $siblingGroup->id],
            ['name' => 'Single After', 'waitlist_order' => 5, 'organization_order' => 5, 'sibling_group_id' => null],
        ];

        $children = $this->getTableLocator()->get('Children');
        foreach ($childrenData as $childData) {
            $child = $children->newEntity($childData + [
                'organization_id' => 1,
                'schedule_id' => $schedule->id,
                'is_integrative' => false,
                'is_active' => true,
            ]);
            if (!$children->save($child)) {
                $this->fail('Could not save child: ' . print_r($child->getErrors(), true));
            }
        }

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/generate-report/' . $schedule->id);

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();

        $waitlistStart = strpos($body, '<div class="waitlist-box">');
        $waitlistEnd = strpos($body, 'total-counting-children', $waitlistStart);
        $this->assertNotFalse($waitlistStart);
        $this->assertNotFalse($waitlistEnd);
        $waitlistHtml = substr($body, $waitlistStart, $waitlistEnd - $waitlistStart);

        preg_match_all('/<span class="child-name"[^>]*>([^<]+)<\/span>/', $waitlistHtml, $matches);
        $this->assertSame([
            'Single Before',
            'Nahla',
            'Ziya',
            'Single Middle',
            'Single After',
        ], $matches[1]);
        $this->assertStringNotContainsString('Sibling Group:', $waitlistHtml);
        $this->assertStringContainsString('grid-column: 1 / -1; background: #fff9c4', $waitlistHtml);
        $this->assertStringContainsString('border-left: 3px solid #ffc107; border-radius: 3px; padding: 3px 0 3px 4px;', $waitlistHtml);
        $this->assertStringNotContainsString('>i</div>', $body);
        $this->assertStringContainsString('If one of the pair children would be the last in line on a day, the parents must agree which of the two will come.', $body);
        $this->assertMatchesRegularExpression('/\.waitlist-box \.child-name,\s*\.always-end-box \.child-name\s*\{\s*font-size:\s*14px;/', $body);
        $this->assertMatchesRegularExpression('/\.explanation p\s*\{\s*margin-bottom:\s*0\.5rem;/', $body);

        $this->get('/schedules/export-csv/' . $schedule->id);
        $this->assertResponseOk();
    }

    /**
     * Test that the default report output still shows assigned children rows.
     *
     * @return void
     */
    public function testReportShowsAssignedChildrenRowsWhenOptionIsDisabled(): void
    {
        $user = $this->createAndLoginUser('report-display-visible@test.com');
        $schedule = $this->createSchedule($user->id, false);
        $this->createWaitlistChildren($schedule->id, 12);

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/generate-report/' . $schedule->id);

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();

        $this->assertGreaterThan(0, substr_count($body, 'class="child-item"'));
        $this->assertGreaterThan(0, substr_count($body, 'class="day-sum"'));
        $this->assertGreaterThan(0, substr_count($body, 'class="firstOnWaitlist-child"'));
        $this->assertStringNotContainsString('day-box first-waitlist-only', $body);
        $this->assertMatchesRegularExpression('/\.day-box\s*\{[^}]*min-height:\s*180px;/', $body);
        $this->assertStringContainsString('class="explanation" style="grid-column: span 4;"', $body);
        $this->assertStringNotContainsString('size: portrait', $body);
        $this->assertStringNotContainsString('repeat(2, 1fr)', $body);
    }

    /**
     * Test that the custom text is persisted through edit and shown below the waitlist.
     *
     * @return void
     */
    public function testCustomTextIsPersistedAndShownBelowWaitlist(): void
    {
        $user = $this->createAndLoginUser('report-custom-text@test.com');
        $schedule = $this->createSchedule($user->id, true);
        $this->createWaitlistChildren($schedule->id, 5);

        $this->session(['Config.language' => 'en']);
        $this->post('/schedules/edit/' . $schedule->id, [
            'title' => 'Report Display Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'show_only_first_waitlist_child' => '1',
            'custom_text' => 'Levin always comes Tue Thu Fri',
        ]);

        $this->assertRedirect(['controller' => 'Schedules', 'action' => 'view', $schedule->id]);

        $schedules = $this->getTableLocator()->get('Schedules');
        $updated = $schedules->get($schedule->id);
        $this->assertSame('Levin always comes Tue Thu Fri', $updated->custom_text);

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/generate-report/' . $schedule->id);

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();

        $waitlistStart = strpos($body, '<div class="waitlist-box">');
        $this->assertNotFalse($waitlistStart);
        $customTextPos = strpos($body, 'Levin always comes Tue Thu Fri', $waitlistStart);
        $this->assertNotFalse($customTextPos);
        $this->assertStringContainsString('<div class="custom-text"', substr($body, $waitlistStart, $customTextPos - $waitlistStart + 200));
    }

    /**
     * Test that the report shows no custom text element when the field is empty.
     *
     * @return void
     */
    public function testReportShowsNoCustomTextWhenEmpty(): void
    {
        $user = $this->createAndLoginUser('report-no-custom-text@test.com');
        $schedule = $this->createSchedule($user->id, true);
        $this->createWaitlistChildren($schedule->id, 5);

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/generate-report/' . $schedule->id);

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();
        $this->assertStringNotContainsString('<div class="custom-text"', $body);
        $this->assertStringNotContainsString('If one of the pair children', $body);
    }

    /**
     * Test that a two-column explanation in full mode stays inside the grid.
     *
     * @return void
     */
    public function testFullModeTwoColumnExplanationDoesNotExtendBeyondGrid(): void
    {
        $user = $this->createAndLoginUser('report-explanation-width@test.com');
        $schedule = $this->createSchedule($user->id, false);
        $this->createWaitlistChildren($schedule->id, 5);

        $schedules = $this->getTableLocator()->get('Schedules');
        $schedule->days_count = 10;
        if (!$schedules->save($schedule)) {
            $this->fail('Could not update schedule days_count');
        }

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/generate-report/' . $schedule->id);

        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();
        $this->assertStringContainsString('class="explanation" style="grid-column: span 2;"', $body);
        $this->assertStringNotContainsString('class="explanation explanation-wide"', $body);
    }

    /**
     * Create user with organization membership and log in.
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
     * Create a schedule for report display tests.
     *
     * @param int $userId User ID
     * @param bool $showOnlyFirstWaitlistChild Display option value
     * @return object Schedule entity
     */
    private function createSchedule(int $userId, bool $showOnlyFirstWaitlistChild): object
    {
        $schedules = $this->getTableLocator()->get('Schedules');
        $schedule = $schedules->newEntity([
            'organization_id' => 1,
            'user_id' => $userId,
            'title' => 'Report Display Test Schedule',
            'starts_on' => '2025-12-01',
            'ends_on' => '2025-12-31',
            'days_count' => 3,
            'capacity_per_day' => 4,
            'state' => 'draft',
            'animal_names_sequence' => '',
            'show_only_first_waitlist_child' => $showOnlyFirstWaitlistChild,
        ]);

        if (!$schedules->save($schedule)) {
            $this->fail('Could not save schedule: ' . print_r($schedule->getErrors(), true));
        }

        return $schedule;
    }

    /**
     * Create children assigned to the schedule and waitlist.
     *
     * @param int $scheduleId Schedule ID
     * @param int $count Number of children
     * @return void
     */
    private function createWaitlistChildren(int $scheduleId, int $count): void
    {
        $children = $this->getTableLocator()->get('Children');

        for ($i = 1; $i <= $count; $i++) {
            $child = $children->newEntity([
                'organization_id' => 1,
                'schedule_id' => $scheduleId,
                'name' => 'Display Child ' . $i,
                'is_integrative' => false,
                'is_active' => true,
                'waitlist_order' => $i,
                'organization_order' => $i,
            ]);

            if (!$children->save($child)) {
                $this->fail('Could not save child: ' . print_r($child->getErrors(), true));
            }
        }
    }
}
