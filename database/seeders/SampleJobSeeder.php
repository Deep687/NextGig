<?php

namespace Database\Seeders;

use App\Actions\JobListing\CreateJobListingAction;
use App\Models\Employer;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SampleJobSeeder extends Seeder
{
    public function run(CreateJobListingAction $create): void
    {
        $companies = [
            ['Copperleaf Studio', 'Pune', [
                ['Laravel Developer', 1200000, 2, 'php,laravel,mysql,rest api', 'Build invoicing APIs and write integration tests for recurring payments.'],
                ['Junior Vue Developer', 650000, 0, 'vue.js,javascript,css', 'Turn design mockups into accessible forms and test them on mobile browsers.'],
                ['Senior Full Stack Engineer', 2400000, 5, 'laravel,vue.js,typescript,postgresql', 'Lead the migration of a billing dashboard to Vue and optimize PostgreSQL queries.'],
                ['Product Designer', 1100000, 2, 'figma,prototyping,user research', 'Interview shop owners and prototype a simpler checkout experience.'],
                ['QA Automation Engineer', 950000, 2, 'playwright,typescript,git', 'Create end-to-end tests for order and refund workflows in CI.'],
            ]],
            ['Relay Freight', 'Bengaluru', [
                ['Backend Engineer', 1700000, 3, 'node.js,typescript,redis', 'Process live shipment updates and improve delivery time estimates.'],
                ['Android Developer', 1500000, 3, 'kotlin,android,sqlite', 'Build offline route maps and sync proof of delivery from driver devices.'],
                ['Cloud Engineer', 2100000, 4, 'aws,terraform,docker', 'Provision test environments and automate deployments for our dispatch service.'],
                ['Data Analyst', 800000, 1, 'sql,excel,power bi', 'Identify late delivery patterns and build weekly reports for warehouse managers.'],
                ['Frontend Engineer', 1400000, 2, 'react,typescript,tailwind css', 'Build interactive fleet maps and accessible dispatch controls.'],
            ]],
            ['Riverbend Analytics', 'Hyderabad', [
                ['Python Developer', 1300000, 2, 'python,fastapi,postgresql', 'Build APIs for importing, validating and exporting customer datasets.'],
                ['Data Engineer', 1850000, 3, 'python,sql,airflow', 'Maintain daily data pipelines and add checks for incomplete warehouse imports.'],
                ['Machine Learning Engineer', 2300000, 4, 'python,pytorch,pandas', 'Train demand forecasts and monitor prediction quality across seasons.'],
                ['Business Intelligence Intern', 360000, 0, 'sql,excel,tableau', 'Help analysts clean sales data and document dashboard metrics.'],
                ['Database Engineer', 2000000, 4, 'postgresql,sql,linux', 'Tune slow analytical queries and plan database upgrades.'],
            ]],
            ['Orchard Learning', 'Ahmedabad', [
                ['Java Developer', 1250000, 2, 'java,spring boot,mysql', 'Implement course enrollment and progress tracking for online classes.'],
                ['Flutter Developer', 1050000, 2, 'flutter,dart,firebase', 'Create downloadable lessons and cross-device progress sync.'],
                ['Junior Web Developer', 550000, 0, 'html,css,javascript', 'Build responsive course pages and improve keyboard navigation.'],
                ['Site Reliability Engineer', 2600000, 5, 'kubernetes,linux,docker,go', 'Monitor live classes and plan capacity for peak exam periods.'],
                ['Technical Writer', 900000, 1, 'markdown,git,rest api', 'Write API tutorials and onboarding guides for school integrations.'],
            ]],
        ];

        foreach ($companies as [$company, $city, $jobs]) {
            $email = 'sample-'.Str::uuid().'@nextgig.test';
            $user = User::create([
                'full_name' => $company.' (Demo)',
                'email' => $email,
                'password' => Str::random(48),
                'role_id' => 2,
            ]);
            $employer = Employer::create([
                'user_id' => $user->id,
                'name' => $user->full_name,
                'email' => $email,
                'address' => $city.', India',
            ]);

            foreach ($jobs as [$title, $salary, $years, $skills, $description]) {
                $tags = collect(explode(',', $skills))->map(fn ($name) =>
                    Tag::firstOrCreate(['name' => $name], ['created_by' => $user->id])->id
                );

                $create->execute([
                    'employer_id' => $employer->id,
                    'title' => $title,
                    'salary' => $salary,
                    'min_years_experience' => $years,
                    'description' => $description."\n\nSample listing for demonstration only.",
                    'tags' => $tags->all(),
                ]);
            }
        }
    }
}
