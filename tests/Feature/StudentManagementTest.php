<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_student_resource_supports_crud_operations(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'user']));

        $studentData = [
            'name' => 'Alex Student',
            'email' => 'alex@example.com',
            'phone' => '555-0100',
            'address' => '1 Example Street',
            'date_of_birth' => '2000-05-10',
        ];

        $this->get(route('students.index'))->assertOk();
        $this->get(route('students.create'))->assertOk();

        $this->post(route('students.store'), $studentData)
            ->assertRedirect(route('students.show', 1));

        $student = Student::query()->firstOrFail();

        $this->get(route('students.show', $student))->assertOk();
        $this->get(route('students.edit', $student))->assertOk();

        $this->put(route('students.update', $student), [
            ...$studentData,
            'name' => 'Alex Updated',
        ])->assertRedirect(route('students.show', $student));

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'name' => 'Alex Updated',
        ]);

        $this->delete(route('students.destroy', $student))
            ->assertRedirect(route('students.index'));

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_api_student_resource_supports_crud_operations(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'user']));

        $studentData = [
            'name' => 'Alex Student',
            'email' => 'alex@example.com',
            'date_of_birth' => '2000-05-10',
        ];

        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->postJson('/api/students', $studentData)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Alex Student')
            ->assertJsonPath('data.phone', null);

        $student = Student::query()->firstOrFail();

        $this->getJson("/api/students/{$student->id}")
            ->assertOk()
            ->assertJsonPath('data.email', 'alex@example.com');

        $this->patchJson("/api/students/{$student->id}", ['name' => 'Alex Updated'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Alex Updated');

        $this->deleteJson("/api/students/{$student->id}")->assertNoContent();

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    public function test_api_student_creation_requires_a_database_valid_date_of_birth(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'user']));

        $this->postJson('/api/students', [
            'name' => 'Alex Student',
            'email' => 'alex@example.com',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('date_of_birth');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_guest_cannot_access_student_resources(): void
    {
        $this->get(route('students.index'))
            ->assertRedirect(route('login'));

        $this->getJson(route('students.data'))->assertUnauthorized();
        $this->getJson('/api/students')->assertUnauthorized();
    }

    public function test_student_index_returns_a_view_without_loading_students(): void
    {
        Student::create([
            'name' => 'Shared Student',
            'email' => 'shared@example.com',
            'date_of_birth' => '2000-05-10',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->get(route('students.index'))
            ->assertOk()
            ->assertViewMissing('students')
            ->assertDontSee('Shared Student');
    }

    public function test_student_data_searches_and_paginates_results(): void
    {
        for ($index = 1; $index <= 11; $index++) {
            Student::create([
                'name' => $index === 5 ? 'Target Student' : "Student {$index}",
                'email' => "student{$index}@example.com",
                'date_of_birth' => '2000-05-10',
            ]);
        }

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson(route('students.data', ['page' => 1]))
            ->assertOk()
            ->assertJsonCount(10, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonPath('students.0.name', 'Student 11');

        $this->getJson(route('students.data', ['search' => 'target', 'page' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'Target Student')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1);

        $this->getJson(route('students.data', ['search' => 'missing', 'page' => 1]))
            ->assertOk()
            ->assertJsonCount(0, 'students')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 1);

        $this->getJson(route('students.data', ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.name', 'Student 1')
            ->assertJsonPath('current_page', 2);
    }

    public function test_students_are_shared_with_all_authenticated_roles(): void
    {
        $student = Student::create([
            'name' => 'Shared Student',
            'email' => 'shared@example.com',
            'date_of_birth' => '2000-05-10',
        ]);

        $this->actingAs(User::factory()->create(['role' => 'user']))
            ->getJson(route('students.data'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Shared Student']);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('students.show', $student))
            ->assertOk()
            ->assertSee('Shared Student');
    }
}
