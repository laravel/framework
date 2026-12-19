<?php

namespace Illuminate\Tests\View;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Stringable;
use Illuminate\Tests\Support\Concerns\TestsInteractsWithDataContract;
use Illuminate\View\ComponentAttributeBag;
use PHPUnit\Framework\TestCase;
use stdClass;

class ViewComponentAttributeBagTest extends TestCase
{
    use TestsInteractsWithDataContract;

    public function testAttributeRetrieval(): void
    {
        $bag = new ComponentAttributeBag(['class' => 'font-bold', 'name' => 'test']);

        $this->assertSame('class="font-bold"', (string) $bag->whereStartsWith('class'));
        $this->assertSame('font-bold', (string) $bag->whereStartsWith('class')->first());
        $this->assertSame('name="test"', (string) $bag->whereDoesntStartWith('class'));
        $this->assertSame('test', (string) $bag->whereDoesntStartWith('class')->first());
        $this->assertSame('class="mt-4 font-bold" name="test"', (string) $bag->merge(['class' => 'mt-4']));
        $this->assertSame('class="mt-4 font-bold" name="test"', (string) $bag->merge(['class' => 'mt-4', 'name' => 'foo']));
        $this->assertSame('class="mt-4 font-bold" id="bar" name="test"', (string) $bag->merge(['class' => 'mt-4', 'id' => 'bar']));
        $this->assertSame('class="mt-4 font-bold" name="test"', (string) $bag(['class' => 'mt-4']));
        $this->assertSame('class="mt-4 font-bold"', (string) $bag->only('class')->merge(['class' => 'mt-4']));
        $this->assertSame('name="test" class="font-bold"', (string) $bag->merge(['name' => 'default']));
        $this->assertSame('class="font-bold" name="test"', (string) $bag->merge([]));
        $this->assertSame('class="mt-4 font-bold"', (string) $bag->merge(['class' => 'mt-4'])->only('class'));
        $this->assertSame('class="mt-4 font-bold"', (string) $bag->only('class')(['class' => 'mt-4']));
        $this->assertSame('font-bold', $bag->get('class'));
        $this->assertSame('bar', $bag->get('foo', 'bar'));
        $this->assertSame('font-bold', $bag['class']);
        $this->assertSame('class="mt-4 font-bold" name="test"', (string) $bag->class('mt-4'));
        $this->assertSame('class="mt-4 font-bold" name="test"', (string) $bag->class(['mt-4']));
        $this->assertSame('class="mt-4 ml-2 font-bold" name="test"', (string) $bag->class(['mt-4', 'ml-2' => true, 'mr-2' => false]));

        $bag = new ComponentAttributeBag(['class' => 'font-bold', 'name' => 'test', 'style' => 'margin-top: 10px']);
        $this->assertSame('class="mt-4 ml-2 font-bold" style="margin-top: 10px;" name="test"', (string) $bag->class(['mt-4', 'ml-2' => true, 'mr-2' => false]));
        $this->assertSame('style="margin-top: 4px; margin-left: 10px; margin-top: 10px;" class="font-bold" name="test"', (string) $bag->style(['margin-top: 4px', 'margin-left: 10px;']));

        $bag = new ComponentAttributeBag(['class' => 'font-bold', 'name' => 'test', 'style' => 'margin-top: 10px; font-weight: bold']);
        $this->assertSame('class="mt-4 ml-2 font-bold" style="margin-top: 10px; font-weight: bold;" name="test"', (string) $bag->class(['mt-4', 'ml-2' => true, 'mr-2' => false]));
        $this->assertSame('style="margin-top: 4px; margin-left: 10px; margin-top: 10px; font-weight: bold;" class="font-bold" name="test"', (string) $bag->style(['margin-top: 4px', 'margin-left: 10px;']));

        $bag = new ComponentAttributeBag([]);

        $this->assertSame('class="mt-4"', (string) $bag->merge(['class' => 'mt-4']));

        $bag = new ComponentAttributeBag([
            'test-string' => 'ok',
            'test-null' => null,
            'test-false' => false,
            'test-true' => true,
            'test-0' => 0,
            'test-0-string' => '0',
            'test-empty-string' => '',
        ]);

        $this->assertSame('test-string="ok" test-true="test-true" test-0="0" test-0-string="0" test-empty-string=""', (string) $bag);
        $this->assertSame('test-string="ok" test-true="test-true" test-0="0" test-0-string="0" test-empty-string=""', (string) $bag->merge());

        $bag = (new ComponentAttributeBag)
            ->merge([
                'test-escaped' => '<tag attr="attr">',
            ]);

        $this->assertSame('test-escaped="&lt;tag attr=&quot;attr&quot;&gt;"', (string) $bag);

        $bag = (new ComponentAttributeBag)
            ->merge([
                'test-string' => 'ok',
                'test-null' => null,
                'test-false' => false,
                'test-true' => true,
                'test-0' => 0,
                'test-0-string' => '0',
                'test-empty-string' => '',
            ]);

        $this->assertSame('test-string="ok" test-true="test-true" test-0="0" test-0-string="0" test-empty-string=""', (string) $bag);

        $bag = (new ComponentAttributeBag)
            ->merge([
                'test-extract-1' => 'extracted-1',
                'test-extract-2' => 'extracted-2',
                'test-discard-1' => 'discarded-1',
                'test-discard-2' => 'discarded-2',
            ]);

        $this->assertSame('test-extract-1="extracted-1" test-extract-2="extracted-2"', (string) $bag->exceptProps([
            'test-discard-1',
            'test-discard-2' => 'defaultValue',
        ]));

        $bag = (new ComponentAttributeBag)
            ->merge([
                'test-extract-1' => 'extracted-1',
                'test-extract-2' => 'extracted-2',
                'test-discard-1' => 'discarded-1',
                'test-discard-2' => 'discarded-2',
            ]);

        $this->assertSame('test-extract-1="extracted-1" test-extract-2="extracted-2"', (string) $bag->onlyProps([
            'test-extract-1',
            'test-extract-2' => 'defaultValue',
        ]));
    }

    public function testFilterReceivesValueAndKey(): void
    {
        $bag = new ComponentAttributeBag(['class' => 'bold', 'name' => 'test', 'data-id' => '1']);

        $filtered = $bag->filter(fn ($value, $key) => $key === 'class' || $value === '1');

        $this->assertInstanceOf(ComponentAttributeBag::class, $filtered);
        $this->assertSame(['class' => 'bold', 'data-id' => '1'], $filtered->all());
    }

    public function testFilteringAttributesByPrefix(): void
    {
        $bag = new ComponentAttributeBag([
            'class' => 'bold',
            'name' => 'test',
            'data-id' => '1',
            'data-role' => 'button',
            'wire:model' => 'value',
        ]);

        $this->assertSame('class="bold" data-id="1" data-role="button"', (string) $bag->whereStartsWith(['class', 'data-']));
        $this->assertSame('wire:model="value"', (string) $bag->whereStartsWith('wire:'));
        $this->assertSame('', (string) $bag->whereStartsWith(''));
        $this->assertSame('name="test"', (string) $bag->whereDoesntStartWith(['class', 'data-', 'wire:']));
        $this->assertSame('class="bold" name="test" data-id="1" data-role="button" wire:model="value"', (string) $bag->whereDoesntStartWith(''));
        $this->assertSame('node="value"', (string) (new ComponentAttributeBag([0 => 'ignored', 'node' => 'value']))->whereStartsWith('node'));
    }

    public function testOnly(): void
    {
        $bag = new ComponentAttributeBag(['class' => 'font-bold', 'name' => 'test', 'id' => 'my-id']);

        $this->assertInstanceOf(ComponentAttributeBag::class, $bag->only('class'));
        $this->assertSame('class="font-bold"', (string) $bag->only('class'));
        $this->assertSame('class="font-bold" name="test"', (string) $bag->only(['class', 'name']));
        $this->assertSame('', (string) $bag->only('missing'));
        $this->assertSame('name="test"', (string) $bag->only(['name', 'missing']));
        $this->assertSame('class="font-bold" name="test" id="my-id"', (string) $bag->only(null));
        $this->assertSame(['class' => 'font-bold'], $bag->all('class'));
    }

    public function testExcept(): void
    {
        $bag = new ComponentAttributeBag(['class' => 'font-bold', 'name' => 'test', 'id' => 'my-id']);

        $this->assertInstanceOf(ComponentAttributeBag::class, $bag->except('class'));
        $this->assertSame('name="test" id="my-id"', (string) $bag->except('class'));
        $this->assertSame('id="my-id"', (string) $bag->except(['class', 'name']));
        $this->assertSame('class="font-bold" name="test" id="my-id"', (string) $bag->except('missing'));
        $this->assertSame('class="font-bold" id="my-id"', (string) $bag->except(['name', 'missing']));
        $this->assertSame('class="font-bold" name="test" id="my-id"', (string) $bag->except(null));
    }

    public function testHas(): void
    {
        $this->assertDataHasContract();
    }

    public function testHasAny(): void
    {
        $this->assertDataHasAnyContract();
    }

    public function testWhenEnum(): void
    {
        $this->assertDataWhenEnumContract();
    }

    public function testMissing(): void
    {
        $this->assertDataMissingContract();
    }

    public function testStr(): void
    {
        $this->assertDataStrContract();
    }

    public function testClamp(): void
    {
        $this->assertDataClampContract();
    }

    public function testDate(): void
    {
        $this->assertDataDateContract();
    }

    public function testInterval(): void
    {
        $this->assertDataIntervalContract();
    }

    public function testUuid(): void
    {
        $this->assertDataUuidContract();
    }

    public function testUlid(): void
    {
        $this->assertDataUlidContract();
    }

    public function testEnum(): void
    {
        $this->assertDataEnumContract();
    }

    public function testEnums(): void
    {
        $this->assertDataEnumsContract();
    }

    public function testArray(): void
    {
        $this->assertDataArrayContract();
        $this->assertDataArrayArrayableContract();
    }

    public function testCollect(): void
    {
        $this->assertDataCollectContract();
    }

    public function testNullValues(): void
    {
        $this->assertDataNullValuesContract();

        $bag = new ComponentAttributeBag(['city' => null]);

        $this->assertSame('default', $bag->string('city', 'default')->value());
        $this->assertTrue($bag->boolean('city', true));
        $this->assertSame(42, $bag->integer('city', 42));
        $this->assertSame(4.2, $bag->float('city', 4.2));
    }

    public function testMergePreservesAttributeOrderAndEscapingWhenKeysAreInterleaved(): void
    {
        $bag = new ComponentAttributeBag([
            'id' => 'button',
            'style' => 'display:block',
            'data-controller' => 'toggle',
            'disabled' => true,
            'class' => 'large',
        ]);

        $merged = $bag->merge([
            'data-controller' => $bag->prepends('menu&nav'),
            'type' => 'button',
        ]);

        $this->assertSame('data-controller="menu&amp;nav toggle" type="button" style="display:block;" class="large" id="button" disabled="disabled"', (string) $merged);
        $this->assertSame('toggle', $bag->get('data-controller'));
    }

    public function testMergeTerminatesDefaultStyleWithSemicolon(): void
    {
        $bag = new ComponentAttributeBag(['style' => 'color: blue']);

        // The default style value is not terminated with a semicolon, so one
        // should be added to keep the resulting declaration list valid.
        $this->assertSame('style="font-weight: bold; color: blue;"', (string) $bag->merge(['style' => 'font-weight: bold']));

        $bag = new ComponentAttributeBag(['style' => 'color: blue']);

        // A default style value that already ends with a semicolon must not gain a second one.
        $this->assertSame('style="font-weight: bold; color: blue;"', (string) $bag->merge(['style' => 'font-weight: bold;']));

        // When no default style is provided the existing value should be returned untouched.
        $bag = new ComponentAttributeBag(['style' => 'color: blue']);

        $this->assertSame('style="color: blue;"', (string) $bag->merge([]));
    }

    public function testAttributeRetrievalUsingDotNotation(): void
    {
        $bag = new ComponentAttributeBag([
            'data.config' => 'value1',
            'x-on:click.prevent' => 'handler',
            'wire:model.lazy' => 'username',
            '@submit.prevent' => 'submitForm',
            'wire:model.debounce.500ms' => 'search',
        ]);

        $this->assertFalse($bag->has('data'));
        $this->assertFalse($bag->has('wire:model.debounce'));

        $this->assertTrue($bag->has('data.config'));
        $this->assertTrue($bag->has('x-on:click.prevent'));
        $this->assertTrue($bag->has('wire:model.lazy'));
        $this->assertTrue($bag->has('@submit.prevent'));
        $this->assertTrue($bag->has('wire:model.debounce.500ms'));

        $this->assertSame('value1', $bag->get('data.config'));
        $this->assertSame('handler', $bag->get('x-on:click.prevent'));
        $this->assertSame('username', $bag->get('wire:model.lazy'));
        $this->assertSame('submitForm', $bag->get('@submit.prevent'));
        $this->assertSame('search', $bag->get('wire:model.debounce.500ms'));
    }

    public function testItMakesAnExceptionForAlpineXdata(): void
    {
        $bag = new ComponentAttributeBag([
            'required' => true,
            'x-data' => true,
        ]);

        $this->assertSame('required="required" x-data=""', (string) $bag);
    }

    public function testItMakesAnExceptionForLivewireWireAttributes(): void
    {
        $bag = new ComponentAttributeBag([
            'wire:loading' => true,
            'wire:loading.remove' => true,
            'wire:poll' => true,
        ]);

        $this->assertSame('wire:loading="" wire:loading.remove="" wire:poll=""', (string) $bag);
    }

    public function testAttributeIsEmpty(): void
    {
        $bag = new ComponentAttributeBag([]);

        $this->assertTrue((bool) $bag->isEmpty());
    }

    public function testAttributeIsNotEmpty(): void
    {
        $bag = new ComponentAttributeBag(['name' => 'test']);

        $this->assertTrue((bool) $bag->isNotEmpty());
    }

    public function testAttributeIsArray(): void
    {
        $bag = new ComponentAttributeBag([
            'name' => 'test',
            'class' => 'font-bold',
        ]);

        $this->assertIsArray($bag->toArray());
        $this->assertEquals(['name' => 'test', 'class' => 'font-bold'], $bag->toArray());
    }

    public function testFilled(): void
    {
        $this->assertDataFilledContract();
    }

    public function testIsNotFilled(): void
    {
        $this->assertDataIsNotFilledContract();
    }

    public function testAnyFilled(): void
    {
        $this->assertDataAnyFilledContract();
    }

    public function testWhenFilled(): void
    {
        $this->assertDataWhenFilledContract();
    }

    public function testWhenHas(): void
    {
        $this->assertDataWhenHasContract();
    }

    public function testWhenMissing(): void
    {
        $this->assertDataWhenMissingContract();
    }

    public function testString(): void
    {
        $this->assertDataStringContract();
        $this->assertDataStringStrictContract();
    }

    public function testBoolean(): void
    {
        $this->assertDataBooleanContract();
        $this->assertDataBooleanStrictContract();
        $this->assertDataBooleanStrictNativeValuesContract();
    }

    public function testInteger(): void
    {
        $this->assertDataIntegerContract();
        $this->assertDataIntegerStrictContract();
    }

    public function testFloat(): void
    {
        $this->assertDataFloatContract();
        $this->assertDataFloatStrictContract();
    }

    public function testExists(): void
    {
        $this->assertDataExistsContract();
    }

    protected static function arrayToDataFactory(array $data)
    {
        return new ComponentAttributeBag($data);
    }

    public function testStringableAttributesAreEscaped(): void
    {
        $xssPayload = 'x" onmouseover=alert(1) data-x="';

        // Plain strings are escaped
        $bag = new ComponentAttributeBag();
        $bag = $bag->merge(['title' => $xssPayload]);
        $this->assertSame('title="x&quot; onmouseover=alert(1) data-x=&quot;"', (string) $bag);

        // Stringable objects should also be escaped
        $bag = new ComponentAttributeBag();
        $bag = $bag->merge(['title' => new Stringable($xssPayload)]);
        $this->assertSame('title="x&quot; onmouseover=alert(1) data-x=&quot;"', (string) $bag);
    }

    public function testHtmlableAttributesAreNotEscaped(): void
    {
        // Htmlable objects should not be escaped
        $bag = new ComponentAttributeBag();
        $bag = $bag->merge(['title' => new HtmlString('<em>safe</em>')]);
        $this->assertSame('title="<em>safe</em>"', (string) $bag);
    }

    public function testMergePreservesClosureDefaults(): void
    {
        $callback = fn (): string => 'foo';

        $bag = (new ComponentAttributeBag)->merge(['callback' => $callback]);

        $this->assertSame($callback, $bag->get('callback'));
    }

    public function testMergePreservesObjectDefaults(): void
    {
        $date = Carbon::parse('2026-01-02');
        $options = new Collection(['a' => 'A']);
        $formatter = new stdClass;

        $bag = (new ComponentAttributeBag)->merge(['date' => $date, 'options' => $options, 'formatter' => $formatter]);

        $this->assertSame($date, $bag->get('date'));
        $this->assertSame($options, $bag->get('options'));
        $this->assertSame($formatter, $bag->get('formatter'));
    }

    public function testObjectDefaultsAreEscapedOnceWhenRendered(): void
    {
        $xssPayload = 'x" onmouseover=alert(1) data-x="';
        $escaped = 'data-options="[&quot;x\&quot; onmouseover=alert(1) data-x=\&quot;&quot;]"';

        $options = new Collection([$xssPayload]);
        $bag = (new ComponentAttributeBag)->merge(['data-options' => $options]);
        $this->assertSame($escaped, (string) $bag);
        $this->assertSame($options->toJson(), (string) $options);

        $bag = new ComponentAttributeBag(['data-options' => (new Collection([$xssPayload]))->escapeWhenCastingToString()]);
        $this->assertSame($escaped, (string) $bag);

        $bag = (new ComponentAttributeBag(['class' => 'foo']))->merge(['class' => new Stringable($xssPayload)]);
        $this->assertSame('class="x&quot; onmouseover=alert(1) data-x=&quot; foo"', (string) $bag);

        $bag = (new ComponentAttributeBag)->merge(['class' => new Stringable($xssPayload)])->merge(['class' => 'foo']);
        $this->assertSame('class="foo x&quot; onmouseover=alert(1) data-x=&quot;"', (string) $bag);
    }

    public function testStringableAttributesInPrependsAreEscaped(): void
    {
        $xssPayload = 'x" onmouseover=alert(1) data-x="';

        $bag = new ComponentAttributeBag(['class' => 'bar']);
        $bag = $bag->merge(['class' => $bag->prepends(new Stringable($xssPayload))]);
        $this->assertStringContainsString('x&quot; onmouseover=alert(1) data-x=&quot;', (string) $bag);
    }

    public function testPrependsAreEscapedWhenAttributeIsNotPresent(): void
    {
        $xssPayload = 'x" onmouseover=alert(1) data-x="';

        $bag = new ComponentAttributeBag();
        $this->assertSame('class="x&quot; onmouseover=alert(1) data-x=&quot;"', (string) $bag->merge(['class' => $bag->prepends($xssPayload)]));
        $this->assertSame('data-foo="x&quot; onmouseover=alert(1) data-x=&quot;"', (string) $bag->merge(['data-foo' => $bag->prepends($xssPayload)]));
        $this->assertSame('data-foo="x&quot; onmouseover=alert(1) data-x=&quot;"', (string) $bag->merge(['data-foo' => $bag->prepends(new Stringable($xssPayload))]));
        $this->assertSame('data-foo="<em>safe</em>"', (string) $bag->merge(['data-foo' => $bag->prepends(new HtmlString('<em>safe</em>'))]));
        $this->assertSame('data-foo="<em>raw</em>"', (string) $bag->merge(['data-foo' => $bag->prepends('<em>raw</em>')], false));
    }

    public function testHtmlableAttributesInPrependsAreNotEscaped(): void
    {
        $bag = new ComponentAttributeBag(['class' => 'bar']);
        $bag = $bag->merge(['class' => $bag->prepends(new HtmlString('<em>safe</em>'))]);
        $this->assertStringContainsString('<em>safe</em>', (string) $bag);
    }
}
