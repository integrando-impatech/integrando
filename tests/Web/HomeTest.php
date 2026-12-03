<?php

namespace Tests\Web;

use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_a_visitor_sees_the_home_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Page $page) => $page
                ->component('Home')
                ->where('studentCount', 0)
                ->where('auth.user', null));
    }
}
