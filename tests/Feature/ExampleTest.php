<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Public root renders University Portfolio white-theme showcase with Portal link.
     */
    public function test_the_application_renders_university_portfolio_at_root(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Twin Campus International University');
        $response->assertSee('Portal');
        $response->assertSee('/login');

        // Faculties & Departments info
        $response->assertSee('Faculty of Science &amp; Engineering', false);
        $response->assertSee('Faculty of Business Administration', false);
        $response->assertSee('Department of Computer Science &amp; Engineering', false);

        // Faculty Members & Academic info
        $response->assertSee('Prof. Dr. Tariq Ahmed');
        $response->assertSee('Dr. Kamal Hossain');
        $response->assertSee('Ph.D. in Computer Science (NUS, Singapore)');

        // Programs, Scholarships, Campus Photo & Campuses
        $response->assertSee('Bachelor of Science in Computer Science');
        $response->assertSee('Merit Excellence Waiver');
        $response->assertSee('Twin Campus - Central Academic Valley');
        $response->assertSee('campus-hero.jpg');
        $response->assertSee('uni-drawer-panel');
        $response->assertSee('Merit Tuition Waiver Calculator');
        $response->assertSee('Frequently Asked Questions');
        $response->assertDontSee('Track Admission');
        $response->assertDontSee('Explore Faculties');
        $response->assertDontSee('Flagship University Campus');

        // Custom 404 page renders cleanly
        $this->get('/nonexistent-university-page-404')
            ->assertStatus(404)
            ->assertSee('We Could Not Find That Page')
            ->assertSee('University Home');

        // Public governance cards display Board of Trustees instead of internal Super Administrator
        $response->assertSee('Board of Trustees')
            ->assertDontSee('Super Administrator')
            ->assertSee('Related Department');

        // Clicking a faculty member photo/name routes to dedicated public faculty profile page
        $facultyMember = \App\Models\User::where('account_type', 'faculty')->where('status', 'active')->firstOrFail();
        $facultyMember->facultyProfile?->update([
            'phd_degree' => 'Ph.D. in Distributed Systems',
            'phd_university' => 'NUS',
            'phd_passing_year' => '2022',
            'msc_degree' => 'M.Sc in AI',
            'msc_university' => 'DIU',
            'msc_passing_year' => '2019',
            'msc_cgpa' => '3.22',
            'bsc_degree' => 'B.Sc. in CSE',
            'bsc_university' => 'BUET',
            'bsc_passing_year' => '2016',
            'bsc_cgpa' => '3.58',
        ]);

        $this->get(route('public.faculty.show', $facultyMember))
            ->assertOk()
            ->assertSee($facultyMember->name)
            ->assertSee('Faculty Information &amp; Academic Dossier', false)
            ->assertSee('Ph.D. in Distributed Systems (NUS)')
            ->assertSee('M.Sc in AI (DIU)')
            ->assertSee('B.Sc. in CSE (BUET)')
            ->assertDontSee('CGPA 3.22')
            ->assertDontSee('CGPA 3.58')
            ->assertDontSee('>2019<', false)
            ->assertDontSee('>2016<', false);

        // Non-faculty accounts return 404 on public faculty profile route
        $studentUser = \App\Models\User::where('account_type', 'student')->firstOrFail();
        $this->get(route('public.faculty.show', $studentUser))
            ->assertStatus(404);

        // Online Admission page provides the Track Application action cleanly
        $this->get('/apply')
            ->assertOk()
            ->assertSee('Track Submitted Application');

        // Login page remains directly accessible
        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);

        // Protected routes still redirect unauthenticated guests to login
        $dashResponse = $this->get('/dashboard');
        $dashResponse->assertRedirect('/login');
    }

    /**
     * Public portfolio handles unseeded empty database gracefully without crashing.
     */
    public function test_university_portfolio_renders_cleanly_with_empty_database(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Twin Campus International University');
        $response->assertSee('Portal');
    }
}
