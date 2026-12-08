<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * Tests the configurable shuffle seed for animal name sequences in schedule settings.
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
     * Shuffling twice with the same seed must produce identical sequences and persist the seed.
     *
     * @return void
     */
    public function testSameSeedProducesSameShuffle(): void
    {
        $user = $this->createAndLoginUser('seed-test@test.com');
        $schedule = $this->createSchedule($user->id);

        $this->post('/schedules/shuffleAnimalNames/' . $schedule->id, ['seed' => '42']);
        $this->assertResponseOk();

        $schedules = $this->getTableLocator()->get('Schedules');
        $first = $schedules->get($schedule->id);
        $this->assertSame(42, (int)$first->shuffle_seed);
        $firstSequence = $first->animal_names_sequence;
        $this->assertNotEmpty($firstSequence);

        $this->post('/schedules/shuffleAnimalNames/' . $schedule->id, ['seed' => '42']);
        $this->assertResponseOk();

        $second = $schedules->get($schedule->id);
        $this->assertSame($firstSequence, $second->animal_names_sequence);
    }

    /**
     * Different seeds should produce different sequences.
     *
     * @return void
     */
    public function testDifferentSeedsProduceDifferentShuffles(): void
    {
        $user = $this->createAndLoginUser('seed-diff@test.com');
        $schedule = $this->createSchedule($user->id);

        $this->post('/schedules/shuffleAnimalNames/' . $schedule->id, ['seed' => '1']);
        $this->assertResponseOk();
        $schedules = $this->getTableLocator()->get('Schedules');
        $seqOne = $schedules->get($schedule->id)->animal_names_sequence;

        $this->post('/schedules/shuffleAnimalNames/' . $schedule->id, ['seed' => '2']);
        $this->assertResponseOk();
        $seqTwo = $schedules->get($schedule->id)->animal_names_sequence;

        $this->assertNotSame($seqOne, $seqTwo);
    }

    /**
     * An empty seed clears the stored seed.
     *
     * @return void
     */
    public function testEmptySeedClearsStoredSeed(): void
    {
        $user = $this->createAndLoginUser('seed-clear@test.com');
        $schedule = $this->createSchedule($user->id);

        $this->post('/schedules/shuffleAnimalNames/' . $schedule->id, ['seed' => '42']);
        $this->assertResponseOk();
        $schedules = $this->getTableLocator()->get('Schedules');
        $this->assertSame(42, (int)$schedules->get($schedule->id)->shuffle_seed);

        $this->post('/schedules/shuffleAnimalNames/' . $schedule->id, ['seed' => '']);
        $this->assertResponseOk();
        $this->assertNull($schedules->get($schedule->id)->shuffle_seed);
    }

    /**
     * The edit form renders the seed input field.
     *
     * @return void
     */
    public function testEditFormContainsSeedField(): void
    {
        $user = $this->createAndLoginUser('seed-form@test.com');
        $schedule = $this->createSchedule($user->id);

        $this->session(['Config.language' => 'en']);
        $this->get('/schedules/edit/' . $schedule->id);
        $this->assertResponseOk();
        $this->assertResponseContains('name="shuffle_seed"');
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
