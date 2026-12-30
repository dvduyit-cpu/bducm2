<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class LanguageCollaboratorRoutingTest extends TestCase
{
    public function test_create_page_is_not_matched_as_a_collaborator_id(): void
    {
        $route = app('router')->getRoutes()->match(Request::create('/language-collaborators/create'));
        $this->assertSame('language-collaborators.create', $route->getName());
        $this->assertSame('create', $route->getActionMethod());
    }

    public function test_existing_collaborator_routes_use_the_controller_model_parameter(): void
    {
        foreach ([
            ['GET', '/language-collaborators/12', 'show'],
            ['GET', '/language-collaborators/12/edit', 'edit'],
            ['PUT', '/language-collaborators/12', 'update'],
            ['DELETE', '/language-collaborators/12', 'destroy'],
            ['GET', '/language-collaborators/12/referrals-export', 'exportReferrals'],
        ] as [$method, $url, $action]) {
            $route = app('router')->getRoutes()->match(Request::create($url, $method));
            $this->assertSame($action, $route->getActionMethod());
            $this->assertSame('12', $route->parameter('languageCollaborator'));
        }
    }
}
