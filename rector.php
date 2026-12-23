<?php

declare(strict_types=1);

use Rector\CodeQuality\Rector\Assign\CombinedAssignRector;
use Rector\CodeQuality\Rector\BooleanNot\SimplifyDeMorganBinaryRector;
use Rector\CodeQuality\Rector\BooleanOr\RepeatedOrEqualToInArrayRector;
use Rector\CodeQuality\Rector\Class_\ReturnIteratorInDataProviderRector;
use Rector\CodeQuality\Rector\Empty_\SimplifyEmptyCheckOnEmptyArrayRector;
use Rector\CodeQuality\Rector\Equal\UseIdenticalOverEqualWithSameTypeRector;
use Rector\CodeQuality\Rector\FuncCall\CompactToVariablesRector;
use Rector\CodeQuality\Rector\FuncCall\SortCallLikeNamedArgsRector;
use Rector\CodeQuality\Rector\FuncCall\UnwrapSprintfOneArgumentRector;
use Rector\CodeQuality\Rector\FunctionLike\SimplifyUselessVariableRector;
use Rector\CodeQuality\Rector\Identical\SimplifyBoolIdenticalTrueRector;
use Rector\CodeQuality\Rector\Identical\StrlenZeroToIdenticalEmptyStringRector;
use Rector\CodeQuality\Rector\If_\SimplifyIfReturnBoolRector;
use Rector\CodingStyle\Rector\ClassMethod\FuncGetArgsToVariadicParamRector;
use Rector\CodingStyle\Rector\Closure\ClosureDelegatingCallToFirstClassCallableRector;
use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\Assign\RemoveDoubleAssignRector;
use Rector\DeadCode\Rector\Assign\RemoveDoubleSelfAssignRector;
use Rector\DeadCode\Rector\Assign\RemoveUnusedVariableAssignRector;
use Rector\DeadCode\Rector\Cast\RecastingRemovalRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveNullTagValueNodeRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedConstructorParamRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPrivateMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedPromotedPropertyRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessParamTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUselessReturnTagRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveVoidDocblockFromMagicMethodRector;
use Rector\DeadCode\Rector\Concat\RemoveConcatAutocastRector;
use Rector\DeadCode\Rector\Foreach_\RemoveUnusedForeachKeyRector;
use Rector\DeadCode\Rector\FunctionLike\NarrowWideUnionReturnTypeRector;
use Rector\DeadCode\Rector\If_\RemoveUnusedNonEmptyArrayBeforeForeachRector;
use Rector\DeadCode\Rector\Node\RemoveNonExistingVarAnnotationRector;
use Rector\DeadCode\Rector\Plus\RemoveDeadZeroAndOneOperationRector;
use Rector\DeadCode\Rector\Property\RemoveUnusedPrivatePropertyRector;
use Rector\DeadCode\Rector\Property\RemoveUselessVarTagRector;
use Rector\DeadCode\Rector\PropertyProperty\RemoveNullPropertyInitializationRector;
use Rector\DeadCode\Rector\Stmt\RemoveUnreachableStatementRector;
use Rector\DeadCode\Rector\Switch_\RemoveDuplicatedCaseInSwitchRector;
use Rector\Php55\Rector\String_\StringClassNameToClassConstantRector;
use Rector\Php74\Rector\Closure\ClosureToArrowFunctionRector;
use Rector\Php80\Rector\Catch_\RemoveUnusedVariableInCatchRector;
use Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector;
use Rector\Php80\Rector\Class_\StringableForToStringRector;
use Rector\Php80\Rector\FuncCall\ClassOnObjectRector;
use Rector\Php80\Rector\Switch_\ChangeSwitchToMatchRector;
use Rector\Php81\Rector\Array_\ArrayToFirstClassCallableRector;
use Rector\PHPUnit\CodeQuality\Rector\ClassMethod\AddKeysExistsAssertForKeyUseRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\AssertEqualsOrAssertSameFloatParameterToSpecificMethodsTypeRector;
use Rector\PHPUnit\CodeQuality\Rector\MethodCall\StringCastAssertStringContainsStringRector;
use Rector\PHPUnit\CodeQuality\Rector\StmtsAwareInterface\DeclareStrictTypesTestsRector;
use Rector\PHPUnit\PHPUnit120\Rector\ClassMethod\ExpressionCreateMockToCreateStubRector;
use Rector\PHPUnit\Set\PHPUnitSetList;
use Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector;
use Rector\TypeDeclaration\Rector\Class_\ReturnTypeFromStrictTernaryRector;
use Rector\TypeDeclaration\Rector\Class_\TypedPropertyFromDocblockSetUpDefinedRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddMethodCallBasedStrictParamTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamArrayDocblockBasedOnCallableNativeFuncCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddParamTypeBasedOnPHPUnitDataProviderRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddReturnTypeDeclarationBasedOnParentClassMethodRector;
use Rector\TypeDeclaration\Rector\ClassMethod\AddVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanConstReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\BoolReturnTypeFromBooleanStrictReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\KnownMagicClassMethodTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NumericReturnTypeFromStrictReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\NumericReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNeverTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnNullableTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnCastRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnDirectArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromReturnNewRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictConstantReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictFluentReturnRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNativeCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNewArrayRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictParamRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedCallRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedPropertyRector;
use Rector\TypeDeclaration\Rector\ClassMethod\ReturnUnionTypeRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StrictArrayParamDimFetchRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictScalarReturnsRector;
use Rector\TypeDeclaration\Rector\ClassMethod\StringReturnTypeFromStrictStringReturnsRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureNeverReturnTypeRector;
use Rector\TypeDeclaration\Rector\Closure\AddClosureVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\Closure\ClosureReturnTypeRector;
use Rector\TypeDeclaration\Rector\FuncCall\AddArrayAnyAllClosureParamTypeRector;
use Rector\TypeDeclaration\Rector\Function_\AddFunctionVoidReturnTypeWhereNoReturnRector;
use Rector\TypeDeclaration\Rector\FunctionLike\AddReturnTypeDeclarationFromYieldsRector;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;
use Rector\TypeDeclarationDocblocks\Rector\Class_\DocblockVarArrayFromGetterReturnRector;
use Rector\TypeDeclarationDocblocks\Rector\Class_\DocblockVarArrayFromPropertyDefaultsRector;
use Rector\TypeDeclarationDocblocks\Rector\ClassMethod\AddParamArrayDocblockFromDimFetchAccessRector;
use Rector\TypeDeclarationDocblocks\Rector\ClassMethod\AddReturnDocblockForJsonArrayRector;
use Rector\TypeDeclarationDocblocks\Rector\ClassMethod\DocblockReturnArrayFromDirectArrayInstanceRector;
use Rector\TypeDeclarationDocblocks\Rector\Property\MergePhpstanDocTagIntoNativeRector;

$skipPHPUnitSetList = [
    AddKeysExistsAssertForKeyUseRector::class,
    AssertEqualsOrAssertSameFloatParameterToSpecificMethodsTypeRector::class,
    DeclareStrictTypesTestsRector::class,
    StringCastAssertStringContainsStringRector::class,
];

// closure and arrow function types, tests and types only for now
$closureReturnTypeRules = [
    AddArrowFunctionReturnTypeRector::class,
    ClosureReturnTypeRector::class,
];

// public and protected method types, tests only, not to break code that extends the framework
$testsOnlyRules = [
    AddParamTypeBasedOnPHPUnitDataProviderRector::class,
    AddReturnTypeDeclarationBasedOnParentClassMethodRector::class,
    AddReturnTypeDeclarationFromYieldsRector::class,
    AddVoidReturnTypeWhereNoReturnRector::class,
    BoolReturnTypeFromBooleanConstReturnsRector::class,
    BoolReturnTypeFromBooleanStrictReturnsRector::class,
    NumericReturnTypeFromStrictScalarReturnsRector::class,
    ReturnIteratorInDataProviderRector::class,
    ReturnNeverTypeRector::class,
    ReturnTypeFromReturnCastRector::class,
    ReturnTypeFromReturnDirectArrayRector::class,
    ReturnTypeFromReturnNewRector::class,
    ReturnTypeFromStrictFluentReturnRector::class,
    ReturnTypeFromStrictNativeCallRector::class,
    ReturnTypeFromStrictNewArrayRector::class,
    ReturnTypeFromStrictParamRector::class,
    ReturnTypeFromStrictTypedPropertyRector::class,
    StrictArrayParamDimFetchRector::class,
    StringReturnTypeFromStrictScalarReturnsRector::class,
    StringReturnTypeFromStrictStringReturnsRector::class,
    TypedPropertyFromAssignsRector::class,
    TypedPropertyFromDocblockSetUpDefinedRector::class,
];

// public and protected method signatures and docblocks, tests and types only, not to break code that extends the framework
$testsAndTypesOnlyRules = [
    AddParamArrayDocblockBasedOnCallableNativeFuncCallRector::class,
    AddParamArrayDocblockFromDimFetchAccessRector::class,
    AddReturnDocblockForJsonArrayRector::class,
    DocblockReturnArrayFromDirectArrayInstanceRector::class,
    DocblockVarArrayFromGetterReturnRector::class,
    DocblockVarArrayFromPropertyDefaultsRector::class,
    KnownMagicClassMethodTypeRector::class,
    MergePhpstanDocTagIntoNativeRector::class,
    NumericReturnTypeFromStrictReturnsRector::class,
    ReturnNullableTypeRector::class,
    ReturnTypeFromStrictConstantReturnRector::class,
    ReturnTypeFromStrictTernaryRector::class,
    ReturnTypeFromStrictTypedCallRector::class,
    ReturnUnionTypeRector::class,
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
        ArrayToFirstClassCallableRector::class,
        ClosureToArrowFunctionRector::class,
        SimplifyDeMorganBinaryRector::class,
        StringableForToStringRector::class,
        __DIR__.'/tests/Foundation/Fixtures/bad-syntax-strategy.php',
        // empty bodies stand in for the methods of the real Pusher class, which return values
        __DIR__.'/tests/Broadcasting/Fixtures/PusherStub.php',
        // the operator can be a Stringable object, match would compare it strictly
        ChangeSwitchToMatchRector::class => [
            __DIR__.'/src/Illuminate/Collections/Traits/EnumeratesValues.php',
        ],
        // the property default is used when the constructor is not called, e.g. in mocks
        ClassPropertyAssignToConstructorPromotionRector::class => [
            __DIR__.'/src/Illuminate/Broadcasting/Broadcasters/RedisBroadcaster.php',
            __DIR__.'/src/Illuminate/Mail/Transport/SesTransport.php',
            __DIR__.'/src/Illuminate/Mail/Transport/SesV2Transport.php',
            __DIR__.'/src/Illuminate/View/AnonymousComponent.php',
            __DIR__.'/src/Illuminate/View/Compilers/Compiler.php',
        ],
        // the closure is bound to the console kernel
        ClosureDelegatingCallToFirstClassCallableRector::class => [
            __DIR__.'/src',
            __DIR__.'/tests/Foundation/Cloud/ExceptionReportingTest.php',
        ],
        // the mock gets its expectations in a helper method
        ExpressionCreateMockToCreateStubRector::class => [
            __DIR__.'/tests/Cache/CacheRedisTaggedCacheReadTest.php',
        ],
        // the unused variable checks that the sent email has the cid line
        RemoveUnusedVariableAssignRector::class => [
            __DIR__.'/tests/Integration/Mail/SendingMarkdownMailTest.php',
        ],
        // the tests read the union return types
        NarrowWideUnionReturnTypeRector::class => [
            __DIR__.'/tests/Container/ContainerTest.php',
            __DIR__.'/tests/Support/SupportReflectsClosuresTest.php',
        ],
        // PHPStan type assertions and a generated cache file
        StringClassNameToClassConstantRector::class => [
            __DIR__.'/tests/Integration/Routing/Fixtures/bootstrap/cache/services.php',
            __DIR__.'/types',
        ],
        // abort() never returns, as its @return tag says
        AddFunctionVoidReturnTypeWhereNoReturnRector::class => [
            __DIR__.'/src/Illuminate/Foundation/helpers.php',
        ],
        // the uploaded files can be null
        AddArrayAnyAllClosureParamTypeRector::class => [
            __DIR__.'/src/Illuminate/Http/Concerns/InteractsWithInput.php',
        ],
        // private members test that they are not exposed
        RemoveUnusedPrivateMethodRector::class => [
            __DIR__.'/tests/Integration/Database/EloquentModelScopeTest.php',
            __DIR__.'/tests/View/ViewComponentTest.php',
        ],
        RemoveUnusedPrivatePropertyRector::class => [
            __DIR__.'/tests/Broadcasting/BroadcastEventTest.php',
            __DIR__.'/tests/View/ViewComponentTest.php',
        ],
        // the test compares the closure source
        AddClosureVoidReturnTypeWhereNoReturnRector::class => [
            __DIR__.'/tests/Foundation/Cloud/ExceptionReportingTest.php',
        ],
        ...array_fill_keys($closureReturnTypeRules, [
            __DIR__.'/config',
            __DIR__.'/src',
            // the test compares the closure source
            __DIR__.'/tests/Foundation/Cloud/ExceptionReportingTest.php',
        ]),
        ...array_fill_keys($testsAndTypesOnlyRules, [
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
        AddClosureNeverReturnTypeRector::class,
        AddClosureVoidReturnTypeWhereNoReturnRector::class,
        AddMethodCallBasedStrictParamTypeRector::class,
        ClassOnObjectRector::class,
        CombinedAssignRector::class,
        CompactToVariablesRector::class,
        FuncGetArgsToVariadicParamRector::class,
        NarrowWideUnionReturnTypeRector::class,
        RecastingRemovalRector::class,
        RemoveConcatAutocastRector::class,
        RemoveDeadZeroAndOneOperationRector::class,
        RemoveDoubleAssignRector::class,
        RemoveDoubleSelfAssignRector::class,
        RemoveDuplicatedCaseInSwitchRector::class,
        RemoveNonExistingVarAnnotationRector::class,
        RemoveNullPropertyInitializationRector::class,
        RemoveNullTagValueNodeRector::class,
        RemoveUnreachableStatementRector::class,
        RemoveUnusedConstructorParamRector::class,
        RemoveUnusedForeachKeyRector::class,
        RemoveUnusedNonEmptyArrayBeforeForeachRector::class,
        RemoveUnusedPromotedPropertyRector::class,
        RemoveUnusedVariableAssignRector::class,
        RemoveUnusedVariableInCatchRector::class,
        RemoveUselessParamTagRector::class,
        RemoveUselessReturnTagRector::class,
        RemoveUselessVarTagRector::class,
        RemoveVoidDocblockFromMagicMethodRector::class,
        RepeatedOrEqualToInArrayRector::class,
        SimplifyBoolIdenticalTrueRector::class,
        SimplifyEmptyCheckOnEmptyArrayRector::class,
        SimplifyIfReturnBoolRector::class,
        SimplifyUselessVariableRector::class,
        SortCallLikeNamedArgsRector::class,
        StrlenZeroToIdenticalEmptyStringRector::class,
        UnwrapSprintfOneArgumentRector::class,
        UseIdenticalOverEqualWithSameTypeRector::class,
    ])
    ->withPreparedSets(
        deadCode: true,
        codeQuality: false,
        codingStyle: false,
        typeDeclarations: true,
        typeDeclarationDocblocks: true,
        privatization: true,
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
