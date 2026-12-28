<?php

namespace Tests\Feature;

use App\Auth\JwtTokens;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Nuwave\Lighthouse\Testing\MakesGraphQLRequests;
use Tests\TestCase;

abstract class GraphQLTestCase extends TestCase
{
    use MakesGraphQLRequests;

    protected ?string $token = null;

    protected function signIn(string $email = 'editor@example.com', bool $admin = true): User
    {
        $user = User::factory()->create(['email' => $email, 'is_admin' => $admin]);
        $this->token = app(JwtTokens::class)->issue($user);

        return $user;
    }

    protected function gql(string $query, array $variables = []): TestResponse
    {
        $headers = $this->token ? ['Authorization' => "Bearer {$this->token}"] : [];

        return $this->postGraphQL(['query' => $query, 'variables' => $variables ?: new \stdClass], $headers);
    }

    protected function addItem(array $input): string
    {
        return $this->gql('mutation($i: ItemInput!) { AddItem(item: $i) { id } }', ['i' => $input])
            ->assertJsonMissingPath('errors')
            ->json('data.AddItem.id');
    }
}
