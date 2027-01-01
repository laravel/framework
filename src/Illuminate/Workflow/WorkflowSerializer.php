<?php

namespace Illuminate\Workflow;

use BackedEnum;
use Illuminate\Workflow\Exceptions\WorkflowException;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;
use Throwable;

class WorkflowSerializer
{
    /**
     * Encode the workflow's properties for persistence.
     */
    public function encode(Workflow $workflow): string
    {
        $properties = [];

        foreach ($this->properties(new ReflectionClass($workflow)) as $property) {
            if ($property->isInitialized($workflow)) {
                $properties[$property->getName()] = $this->ensureStorable(
                    $workflow, $property, $property->getValue($workflow)
                );
            }
        }

        try {
            return json_encode((object) $properties, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new WorkflowException(
                'Unable to encode the properties of workflow ['.$workflow::class."] as JSON: {$e->getMessage()}", previous: $e
            );
        }
    }

    /**
     * Ensure the property value survives being stored as JSON and restored.
     */
    protected function ensureStorable(Workflow $workflow, ReflectionProperty $property, mixed $value, int $depth = 0): mixed
    {
        if ($depth >= 512) {
            throw new WorkflowException("Workflow property [{$property->getName()}] is recursive or exceeds the JSON nesting limit.");
        }

        if ($value instanceof BackedEnum) {
            $type = $property->getType();

            if ($depth > 0 || ! $type instanceof ReflectionNamedType || $type->getName() !== $value::class) {
                throw new WorkflowException("Declare [{$property->getName()}] with its backed enum type or store the enum's backing value.");
            }

            return $value->value;
        }

        if (is_array($value)) {
            foreach ($value as $item) {
                $this->ensureStorable($workflow, $property, $item, $depth + 1);
            }
        } elseif (is_object($value)) {
            throw new WorkflowException(sprintf(
                'Property [%s] of workflow [%s] holds an instance of [%s]. Workflows may only hold scalars, arrays, and backed enums, so store an identifier such as a model key instead.',
                $property->getName(), $workflow::class, $value::class,
            ));
        }

        return $value;
    }

    /**
     * Restore a workflow instance from its stored properties.
     *
     * @param  class-string<Workflow>  $class
     */
    public function decode(string $class, string $input): Workflow
    {
        $properties = json_decode($input, true, 512, JSON_THROW_ON_ERROR);

        $reflection = new ReflectionClass($class);

        $workflow = $reflection->newInstanceWithoutConstructor();

        foreach ($this->properties($reflection) as $property) {
            $name = $property->getName();

            if (! array_key_exists($name, $properties ?? [])) {
                if ($property->isPromoted()) {
                    $this->restoreDefault($workflow, $property);
                }

                continue;
            }

            $value = $properties[$name];
            $type = $property->getType();

            if ($value !== null && $type instanceof ReflectionNamedType && is_subclass_of($type->getName(), BackedEnum::class)) {
                $value = $type->getName()::from($value);
            }

            $property->setValue($workflow, $value);
        }

        return $workflow;
    }

    /**
     * Apply a promoted property's constructor default to runs started before it existed.
     */
    protected function restoreDefault(Workflow $workflow, ReflectionProperty $property): void
    {
        foreach ($property->getDeclaringClass()->getConstructor()->getParameters() as $parameter) {
            if ($parameter->getName() === $property->getName() && $parameter->isDefaultValueAvailable()) {
                $property->setValue($workflow, $parameter->getDefaultValue());

                return;
            }
        }
    }

    /**
     * Include private inputs from base classes without silently overwriting another property.
     *
     * @return iterable<ReflectionProperty>
     */
    protected function properties(ReflectionClass $class): iterable
    {
        $seen = [];

        do {
            foreach ($class->getProperties() as $property) {
                if ($property->isStatic() || $property->getDeclaringClass()->getName() !== $class->getName()) {
                    continue;
                }

                $name = $property->getName();

                if (isset($seen[$name])) {
                    if ($property->isPrivate()) {
                        throw new WorkflowException("Workflow properties must have unique names. Property [{$name}] is declared twice.");
                    }

                    continue;
                }

                $seen[$name] = true;

                yield $property;
            }
        } while ($class = $class->getParentClass());
    }
}
