<?php
namespace Rs\Json\Patch\Operations;

use Rs\Json\Patch\InvalidOperationException;
use Rs\Json\Patch\Operation;
use Rs\Json\Pointer;
use Rs\Json\Pointer\NonexistentValueReferencedException;

class Test extends Operation
{
    /**
     * Used for bitmap operations to find out if allowed or not
     *
     * @const int
     */
    const APPLY = 32;

    /**
     * @param \stdClass $operation
     *
     * @throws \Rs\Json\Patch\InvalidOperationException
     * @throws \RuntimeException
     */
    public function __construct(\stdClass $operation)
    {
        $this->assertMandatories($operation);
        parent::__construct('test', $operation);
    }

    /**
     * @param  string $targetDocument
     *
     * @throws \Rs\Json\Patch\InvalidOperationException
     * @throws \Rs\Json\Pointer\InvalidJsonException
     * @throws \Rs\Json\Pointer\InvalidPointerException
     * @throws \Rs\Json\Pointer\NonWalkableJsonException
     * @throws \RuntimeException
     */
    public function perform(mixed $targetDocument): string|bool
    {
        $pointer = new Pointer($targetDocument);

        try {
            $get = $pointer->get($this->getPath());
            // Pointer::get() method can return mixed result, we should force type to array for json string
            if ($this->isValidJsonString($get)) {
                $get = \json_decode($get);
            }
        } catch (NonexistentValueReferencedException $e) {
            $get = null;
        }

        $value = $this->getValue();

        /**
         * to remain backwards compatible, we support testing a $value of array with non-numeric indexes
         * to a $get of object.. in that case, we cast $value to object
         */
        if (\is_array($value) && !empty($value)) {
            // in if to remain php 5.4 compatible
            $keys = \array_keys($value);
            if (!\ctype_digit((string) $keys[0])) {
                $value = (object) $value;
            }
        }

        if (\is_array($value) && \is_array($get)) {
            return $this->arraysAreIdentical($value, $get);
        }

        if (\is_object($value) && \is_object($get)) {
            return ($get == $value);
        }

        return ($get === $value);
    }

    /**
     * Guard the mandatory operation property
     *
     * @param  \stdClass $operation $operation The operation structure.
     *
     * @throws \Rs\Json\Patch\InvalidOperationException
     */
    protected function assertMandatories(\stdClass $operation):void
    {
        if (!\property_exists($operation, 'value')) {
            throw new InvalidOperationException('Mandatory value property not set');
        }
    }

    /**
     * Check if string is a valid JSON string
     */
    private function isValidJsonString(mixed $string):bool
    {
        if (\is_string($string) && \strlen($string)) {
            // Decode and check last error
            $result = \json_decode($string);
            return (\json_last_error() === JSON_ERROR_NONE) && ($result != $string);
        }

        return false;
    }

    /**
     * @param array $value
     * @param array $get
     *
     * @return bool
     */
    private function arraysAreIdentical(array $value, array $get)
    {
        \asort($get);
        \asort($value);

        return $this->valuesAreIdentical($get, $value);
    }

    private function valuesAreIdentical(mixed $get, mixed $value, int $depth = 0): bool
    {
        if ($depth > 512) {
            return false;
        }

        if (\is_array($get) && \is_array($value)) {
            if (\count($get) !== \count($value)) {
                return false;
            }
            foreach ($get as $key => $item) {
                if (!\array_key_exists($key, $value) || !$this->valuesAreIdentical($item, $value[$key], $depth + 1)) {
                    return false;
                }
            }
            return true;
        }

        if (\is_object($get) && \is_object($value)) {
            $properties = (array) $get;
            if (\count($properties) !== \count((array) $value)) {
                return false;
            }
            foreach ($properties as $key => $item) {
                if (!\property_exists($value, $key) || !$this->valuesAreIdentical($item, $value->{$key}, $depth + 1)) {
                    return false;
                }
            }
            return true;
        }

        if ((\is_int($get) || \is_float($get)) && (\is_int($value) || \is_float($value))) {
            return $get == $value;
        }

        return $get === $value;
    }
}
