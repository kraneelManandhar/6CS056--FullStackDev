<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_course_creation_saves_the_course_form_fields(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->post(route('courses.store'), [
                'name' => 'Web Development',
                'description' => 'Learn to build web applications.',
                'duration' => 12,
                'fee' => 500,
                'difficulty' => 'Medium',
                'is_active' => 1,
            ])
            ->assertRedirect(route('courses.index'));

        $this->assertDatabaseHas('courses', [
            'user_id' => $user->id,
            'name' => 'Web Development',
            'duration' => 12,
            'fee' => 500,
            'difficulty' => 'Medium',
            'is_active' => 1,
        ]);
    }

    public function test_web_course_creation_rejects_a_fee_above_the_database_limit(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->post(route('courses.store'), [
                'name' => 'Web Development',
                'description' => 'Learn to build web applications.',
                'duration' => 12,
                'fee' => '2345421344321',
                'difficulty' => 'Medium',
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('fee');

        $this->assertDatabaseCount('courses', 0);
    }

    public function test_guests_cannot_access_course_resources(): void
    {
        $this->get(route('courses.index'))
            ->assertRedirect(route('login'));

        $this->getJson('/api/courses')->assertUnauthorized();
    }

    public function test_only_course_owners_and_admins_can_access_a_course(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $course = $owner->courses()->create([
            'name' => 'Owner Course',
            'description' => 'Owned by one user.',
            'duration' => 12,
            'fee' => 500,
            'difficulty' => 'Medium',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('courses.show', $course))
            ->assertForbidden();

        $this->actingAs($owner)
            ->get(route('courses.show', $course))
            ->assertOk();

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('courses.show', $course))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('courses.index'))
            ->assertOk()
            ->assertSee('Owner Course');

        Sanctum::actingAs(User::factory()->create(['role' => 'user']));
        $this->getJson("/api/courses/{$course->id}")->assertForbidden();

        Sanctum::actingAs($admin);
        $this->getJson('/api/courses')
            ->assertOk()
            ->assertJsonFragment(['name' => 'Owner Course']);
    }

    public function test_course_search_is_scoped_to_the_owner_unless_the_user_is_an_admin(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherUser = User::factory()->create(['role' => 'user']);
        $owner->courses()->create([
            'name' => 'Laravel Foundations',
            'description' => 'Owned by the current user.',
            'duration' => 12,
            'fee' => 500,
            'difficulty' => 'Medium',
        ]);
        $otherUser->courses()->create([
            'name' => 'Laravel Advanced',
            'description' => 'Owned by another user.',
            'duration' => 8,
            'fee' => 600,
            'difficulty' => 'Hard',
        ]);

        $this->actingAs($owner)
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Laravel Foundations')
            ->assertJsonMissingPath('0.user_id');

        $this->getJson(route('courses.search', ['search' => 'Missing']))
            ->assertOk()
            ->assertJsonCount(0);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson(route('courses.search', ['search' => 'Laravel']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Laravel Foundations'])
            ->assertJsonFragment(['name' => 'Laravel Advanced']);
    }

    public function test_api_course_creation_assigns_the_authenticated_owner(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        Sanctum::actingAs($user);

        $this->postJson('/api/courses', [
            'name' => 'API Course',
            'description' => 'Created through the API.',
            'duration' => 8,
            'fee' => 250,
            'difficulty' => 'Easy',
        ])->assertCreated();

        $this->assertDatabaseHas('courses', [
            'user_id' => $user->id,
            'name' => 'API Course',
        ]);
    }
}
