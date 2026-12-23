<?php

namespace Illuminate\Tests\Integration\Database;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PHPUnit\Framework\Attributes\TestWith;

class DatabaseWildcardPresenceRulesTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('first_name');
        });

        DB::table('users')->insert([['first_name' => 'John'], ['first_name' => 'Jim']]);
    }

    public function testExistsAndUniqueLookUpWildcardRowsTogether(): void
    {
        $data = ['users' => [
            ['id' => 1, 'first_name' => 'Taylor'],
            ['id' => 99, 'first_name' => 'John'],
            ['id' => 2, 'first_name' => 'Abigail'],
            ['id' => 2, 'first_name' => 'Jim'],
        ]];

        $validator = Validator::make($data, [
            'users.*.id' => 'required|integer|exists:users,id',
            'users.*.first_name' => ['required', 'string', Rule::unique('users')->ignore(2)],
        ]);

        DB::enableQueryLog();

        $this->assertSame(['users.1.id', 'users.1.first_name'], $validator->errors()->keys());
        $this->assertCount(2, DB::getQueryLog());

        // Validating again must not reuse the previous result...
        DB::table('users')->where('first_name', 'John')->update(['first_name' => 'Johnny']);

        $this->assertFalse($validator->passes());
        $this->assertSame(['users.1.id'], $validator->errors()->keys());
    }

    public function testExistsLooksUpWildcardRowsInChunks(): void
    {
        $validator = Validator::make(['ids' => range(1, 401)], ['ids.*' => 'integer|exists:users,id']);

        DB::enableQueryLog();

        $this->assertCount(399, $validator->errors()->keys());
        $this->assertCount(3, DB::getQueryLog());
    }

    public function testExistsWithQueryCallbackLooksUpWildcardRowsTogether(): void
    {
        $validator = Validator::make(['names' => ['John', 'Jim', 'Taylor']], [
            'names.*' => Rule::exists('users', 'first_name')->where(fn ($query) => $query->where('id', '>', 1)),
        ]);

        DB::enableQueryLog();

        $this->assertSame(['names.0', 'names.2'], $validator->errors()->keys());
        $this->assertCount(1, DB::getQueryLog());
    }

    #[TestWith(['integer'])]
    #[TestWith(['regex:/^\d+$/'])]
    #[TestWith(['digits:1'])]
    public function testValuesFailingAnEarlierRuleAreNotLookedUp(string $rule): void
    {
        $validator = Validator::make(['ids' => ['1', 'abc', '2', '3']], ['ids.*' => $rule.'|exists:users,id']);

        DB::enableQueryLog();

        $this->assertSame(['ids.1', 'ids.3'], $validator->errors()->keys());
        $this->assertSame(['1', '2', '3'], DB::getQueryLog()[0]['bindings']);
    }

    public function testRowsAreLookedUpSeparatelyWhenAnEarlierRuleMayDependOnMoreThanTheValue(): void
    {
        $validator = Validator::make(['names' => ['John', 'Taylor']], [
            'names.*' => [fn ($attribute, $value, $fail) => null, 'exists:users,first_name'],
        ]);

        DB::enableQueryLog();

        $this->assertSame(['names.1'], $validator->errors()->keys());
        $this->assertCount(2, DB::getQueryLog());
    }
}
