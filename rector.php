<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\FuncCall\CompactToVariablesRector;
use Rector\CodeQuality\Rector\FuncCall\SortCallLikeNamedArgsRector;
use Rector\CodeQuality\Rector\Identical\StrlenZeroToIdenticalEmptyStringRector;
use Rector\CodingStyle\Rector\ArrowFunction\ArrowFunctionDelegatingCallToFirstClassCallableRector;
use Rector\CodingStyle\Rector\Closure\ClosureDelegatingCallToFirstClassCallableRector;
use Rector\CodingStyle\Rector\FuncCall\FunctionFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\DeadCode\Rector\Property\RemoveUselessVarTagRector;
use Rector\Php55\Rector\Class_\ClassConstantToSelfClassRector;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php70\Rector\FuncCall\RandomFunctionRector;
use Rector\Php71\Rector\BinaryOp\BinaryOpBetweenNumberAndStringRector;
use Rector\Php71\Rector\FuncCall\RemoveExtraParametersRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php80\Rector\Class_\StringableForToStringRector;
use Rector\Php80\Rector\ClassConstFetch\ClassOnThisVariableObjectRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\Php81\Rector\Property\ReadOnlyPropertyRector;
use Rector\Php83\Rector\ClassConst\AddTypeToConstRector;
use Rector\Php83\Rector\FuncCall\DynamicClassConstFetchRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\NarrowUnusedSetUpDefinedPropertyRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\YieldDataProviderRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\AddInstanceofAssertForNullableInstanceRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\NoSetupWithParentCallOverrideRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertComparisonToSpecificMethodRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEmptyNullableObjectToAssertInstanceofRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEqualsOrAssertSameFloatParameterToSpecificMethodsTypeRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEqualsToSameRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertIssetToSpecificMethodRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\StringCastAssertStringContainsStringRector;
use Rector\PHPUnit\CodeQuality\Rector\StmtsAwareInterface\DeclareStrictTypesTestsRector;
use Rector\PHPUnit\Set\PHPUnitSetList;
use Rector\Privatization\Rector\Class_\FinalizeTestCaseClassRector;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanConstReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanStrictReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NumericReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnCastRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnNewRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictFluentReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNativeCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNewArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictParamRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedPropertyRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictStringReturnsRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureNeverReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;

$skipPHPUnitSetList = [
    AddInstanceofAssertForNullableInstanceRector::class,
    AssertComparisonToSpecificMethodRector::class,
    AssertEmptyNullableObjectToAssertInstanceofRector::class,
    AssertEqualsOrAssertSameFloatParameterToSpecificMethodsTypeRector::class,
    AssertEqualsToSameRector::class,
    AssertIssetToSpecificMethodRector::class,
    DeclareStrictTypesTestsRector::class,
    FinalizeTestCaseClassRector::class,
    NarrowUnusedSetUpDefinedPropertyRector::class,
    NoSetupWithParentCallOverrideRector::class,
    StringCastAssertStringContainsStringRector::class,
    YieldDataProviderRector::class,
];

// closure and arrow function types, tests and types only for now
$closureReturnTypeRules = [
    AddArrowFunctionReturnTypeRector::class,
    AddClosureVoidReturnTypeWhereNoReturnRector::class,
    ClosureReturnTypeRector::class,
];

// public and protected method types, tests only, not to break code that extends the framework
$testsOnlyRules = [
    BoolReturnTypeFromBooleanStrictReturnsRector::class,
    ReturnNeverTypeRector::class,
    ReturnTypeFromReturnCastRector::class,
    ReturnTypeFromReturnNewRector::class,
    ReturnTypeFromStrictFluentReturnRector::class,
    ReturnTypeFromStrictNativeCallRector::class,
    ReturnTypeFromStrictNewArrayRector::class,
    ReturnTypeFromStrictParamRector::class,
    ReturnTypeFromStrictTypedPropertyRector::class,
    StringReturnTypeFromStrictStringReturnsRector::class,
];

// public method return types, tests and types only, nothing outside can extend them
$testReturnTypeRules = [
    BoolReturnTypeFromBooleanConstReturnsRector::class,
    NumericReturnTypeFromStrictScalarReturnsRector::class,
    StringReturnTypeFromStrictScalarReturnsRector::class,
];

return RectorConfig::configure()
    ->withRootFiles()
    ->withPaths([
        __DIR__.'/config',
        __DIR__.'/src',
        __DIR__.'/tests',
        __DIR__.'/types',
    ])
    ->withSkip([
        ...$skipPHPUnitSetList,
        AddTypeToConstRector::class,
        ArrayToFirstClassCallableRector::class,
        ArrowFunctionDelegatingCallToFirstClassCallableRector::class,
        BinaryOpBetweenNumberAndStringRector::class,
        ChangeSwitchToMatchRector::class,
        ClassConstantToSelfClassRector::class,
        ClassOnThisVariableObjectRector::class,
        ClosureDelegatingCallToFirstClassCallableRector::class,
        ClosureToArrowFunctionRector::class,
        DynamicClassConstFetchRector::class,
        FunctionFirstClassCallableRector::class,
        RandomFunctionRector::class,
        ReadOnlyPropertyRector::class,
        RemoveExtraParametersRector::class,
        StringClassNameToClassConstantRector::class,
        StringableForToStringRector::class,
        'tests/Foundation/fixtures/bad-syntax-strategy.php',
        ...array_fill_keys([...$closureReturnTypeRules, ...$testReturnTypeRules], [
            __DIR__.'/config',
            __DIR__.'/src',
        ]),
        ...array_fill_keys($testsOnlyRules, [
            __DIR__.'/config',
            __DIR__.'/src',
            __DIR__.'/types',
        ]),
    ])
    ->withRules([
        ...$closureReturnTypeRules,
        ...$testsOnlyRules,
        ...$testReturnTypeRules,
        AddClosureNeverReturnTypeRector::class,
        CompactToVariablesRector::class,
        RemoveUselessParamTagRector::class,
        RemoveUselessReturnTagRector::class,
        RemoveUselessVarTagRector::class,
        SortCallLikeNamedArgsRector::class,
        StrlenZeroToIdenticalEmptyStringRector::class,
        TypedPropertyFromAssignsRector::class,
    ])
    ->withPreparedSets(
        deadCode: false,
        codeQuality: false,
        codingStyle: false,
        typeDeclarations: false,
        typeDeclarationDocblocks: false,
        privatization: false,
        naming: false,
        instanceOf: false,
        earlyReturn: false,
    )
    ->withSets([
        PHPUnitSetList::ANNOTATIONS_TO_ATTRIBUTES,
        PHPUnitSetList::PHPUNIT_CODE_QUALITY,
        PHPUnitSetList::PHPUNIT_MOCK_TO_STUB,
    ])
    ->withPhpSets(php83: true);
