<?php

namespace Tests\Feature;

use App\Models\Item;
use Illuminate\Foundation\Testing\DatabaseTruncation;

/** The raw Item and ledger API is for site admins: anyone can join the site and get a token. */
class AdminApiTest extends GraphQLTestCase
{
    use DatabaseTruncation;

    protected $tablesToTruncate = ['items', 'search_documents', 'users'];

    public function test_a_member_cannot_use_the_admin_api(): void
    {
        $this->signIn('admin@example.com');
        $id = $this->addItem(['contentType' => 'organisation', 'title' => 'Draft with a private email']);

        $this->token = $this->postJson('/api/auth/register', ['email' => 'joe@example.com', 'password' => 'Secret-123'])->assertOk()->json('token');
        app('auth')->forgetGuards();

        foreach ([
            'mutation { AddItem(item: { contentType: "x", title: "y" }) { id } }',
            "mutation { UpdateItem(item: { id: \"{$id}\", contentType: \"organisation\", title: \"Mine now\" }) { id } }",
            "mutation { DeleteItem(id: \"{$id}\") }",
            "{ GetItem(id: \"{$id}\") { title } }",
            '{ GetItems { title } }',
            '{ LedgerHistory(kind: "enquiry") { id } }',
            'mutation { AppendLedgerEntry(entry: { kind: "enquiry" }) { id } }',
        ] as $query) {
            $this->gql($query)->assertJsonPath('errors.0.extensions.code', 'AUTH_NOT_AUTHORIZED');
        }
        $this->assertSame('Draft with a private email', Item::query()->findOrFail($id)->title);
    }

    public function test_reading_items_needs_a_token(): void
    {
        $this->gql('{ GetItems { title } }')->assertJsonPath('errors.0.extensions.code', 'AUTH_NOT_AUTHENTICATED');
    }
}
