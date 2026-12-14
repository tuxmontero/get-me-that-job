<?php

namespace Database\Seeders;

use App\Models\QuestionSource;
use Illuminate\Database\Seeder;

class QuestionSourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            [
                'slug' => 'chassing-linux-sysadmin-interview-questions',
                'name' => 'chassing/linux-sysadmin-interview-questions',
                'url' => 'https://github.com/chassing/linux-sysadmin-interview-questions',
                'license' => 'Unlicense',
                'license_url' => 'https://unlicense.org/',
                'redistributable' => true,
                'allows_derivatives' => true,
                'enabled' => false,
            ],
            [
                'slug' => 'trimstray-test-your-sysadmin-skills',
                'name' => 'trimstray/test-your-sysadmin-skills',
                'url' => 'https://github.com/trimstray/test-your-sysadmin-skills',
                'license' => 'MIT',
                'license_url' => 'https://opensource.org/license/mit',
                'redistributable' => true,
                'allows_derivatives' => true,
                'enabled' => false,
            ],
            [
                'slug' => 'donnemartin-system-design-primer',
                'name' => 'donnemartin/system-design-primer',
                'url' => 'https://github.com/donnemartin/system-design-primer',
                'license' => 'CC BY 4.0',
                'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
                'redistributable' => true,
                'allows_derivatives' => true,
                'enabled' => false,
            ],
            [
                'slug' => 'bregman-arie-devops-exercises',
                'name' => 'bregman-arie/devops-exercises',
                'url' => 'https://github.com/bregman-arie/devops-exercises',
                'license' => 'CC BY-NC-ND 3.0',
                'license_url' => 'https://creativecommons.org/licenses/by-nc-nd/3.0/',
                'redistributable' => false,
                'allows_derivatives' => false,
                'enabled' => false,
            ],
        ];

        foreach ($sources as $source) {
            QuestionSource::query()->firstOrCreate(['slug' => $source['slug']], $source);
        }
    }
}
