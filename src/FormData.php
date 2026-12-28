<?php

namespace Assegai\Forms;

use Assegai\Forms\Attributes\AsForm;
use Assegai\Forms\Attributes\AsFormControl;
use Assegai\Forms\Exceptions\FormException;
use Assegai\Forms\Interfaces\FormDataInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionProperty;
use stdClass;

/**
 * Class FormData. Represents a form data object.
 *
 * @package Assegai\Forms
 */
class FormData implements FormDataInterface
{
  /**
   * @var array<array> The form data.
   */
  protected array $data = [];

  /**
   * FormData constructor.
   *
   * @param array $data The form data.
   */
  public function __construct(array $data = [])
  {
    foreach ($data as $key => $value)
    {
      $this->set($key, $value);
    }
  }

  /**
   * @inheritDoc
   */
  public function append(string $key, mixed $value): void
  {
    if (!$this->has($key))
    {
      $this->data[$key] = [];
    }

    $this->data[$key][] = $value;
  }

  /**
   * @inheritDoc
   */
  public function delete(string $key): void
  {
    unset($this->data[$key]);
  }

  /**
   * Returns each key with all of its values.
   */
  public function getEntries(): array
  {
    return $this->entries();
  }

  /** @deprecated Use getEntries() instead. Scheduled for removal in Assegai Forms 0.13.0. */
  public function entries(): array
  {
    return $this->data;
  }

  /**
   * @inheritDoc
   */
  public function get(string $key): mixed
  {
    return array_first($this->data[$key] ?? []);
  }

  /**
   * Returns a form field value using the same naming as Form::getFieldValue().
   *
   * @param string $key The field name.
   * @return mixed
   */
  public function getFieldValue(string $key): mixed
  {
    return $this->get($key);
  }

  /**
   * @inheritDoc
   */
  public function getAll(string $key): array
  {
    return $this->data[$key] ?? [];
  }

  /**
   * @inheritDoc
   */
  public function has(string $key): bool
  {
    return isset($this->data[$key]);
  }

  /**
   * Returns the keys in field order.
   */
  public function getKeys(): array
  {
    return $this->keys();
  }

  /** @deprecated Use getKeys() instead. Scheduled for removal in Assegai Forms 0.13.0. */
  public function keys(): array
  {
    return array_keys($this->data);
  }

  /**
   * @inheritDoc
   */
  public function set(string $key, mixed $value): void
  {
    if (!$this->has($key))
    {
      $this->data[$key] = [];
    }

    $this->data[$key][0] = $value;
  }

  /**
   * Returns the first value of each field, in key order.
   */
  public function getValues(): array
  {
    return $this->values();
  }

  /** @deprecated Use getValues() instead. Scheduled for removal in Assegai Forms 0.13.0. */
  public function values(): array
  {
    $values = [];

    foreach ($this->data as $datum)
    {
      if (!is_array($datum))
      {
        continue;
      }

      $values[] = array_first($datum);
    }

    return $values;
  }

  /**
   * @inheritDoc
   */
  public function toArray(array $propertyMap = []): array
  {
    $array = array_combine($this->getKeys(), $this->getValues()) ?: [];

    if (empty($propertyMap))
    {
      return $array;
    }

    $mappedArray = [];

    foreach ($array as $key => $value)
    {
      $mappedArray[$propertyMap[$key] ?? $key] = $value;
    }

    return $mappedArray;
  }

  /**
   * @inheritDoc
   */
  public function toObject(?string $templateClass = null): object
  {
    $object = new stdClass();
    $map = $this->toArray();

    if ($templateClass)
    {
      if (!class_exists($templateClass))
      {
        throw new FormException('Template class does not exist.');
      }

      # Attempt to get the AsForm attribute from the template class.
      $templateClassReflection = new ReflectionClass($templateClass);

      try
      {
        $object = $templateClassReflection->newInstance();
      }
      catch (ReflectionException $e)
      {
        throw new FormException($e->getMessage(), $e->getCode(), $e->getPrevious());
      }
      $asFormAttributeReflection = $templateClassReflection->getAttributes(AsForm::class);

      if (!$asFormAttributeReflection)
      {
        throw new FormException('Template class does not have the AsForm attribute.');
      }

      # If the template class has the AsForm attribute, use it to map the form data to the template class.
      $replacementMap = [];
      $formDataProperties = $templateClassReflection->getProperties(ReflectionProperty::IS_PUBLIC);

      foreach ($formDataProperties as $reflectionProperty)
      {
        $asFormControlAttributeReflection = $reflectionProperty->getAttributes(AsFormControl::class);

        if (!$asFormControlAttributeReflection)
        {
          continue;
        }

        /** @var AsFormControl $asFormControlAttribute */
        $asFormControlAttribute = $asFormControlAttributeReflection[0]->newInstance();
        $name = $asFormControlAttribute->name ?? $reflectionProperty->getName();
        $replacementMap[$reflectionProperty->getName()] =
          $this->get($name) ??
          $reflectionProperty->getValue($object) ??
          $asFormControlAttribute->defaultValue;
      }

      $map = $replacementMap;
    }

    foreach ($map as $key => $value)
    {
      $object->$key = $value;
    }

    return $object;
  }
}
