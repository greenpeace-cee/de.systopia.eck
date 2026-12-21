<?php

declare(strict_types = 1);

namespace CRM\Eck\Page\Entity;

use Civi\Api4\CustomField;
use Civi\Api4\CustomGroup;
use Civi\Api4\EckEntityType;
use Civi\Api4\OptionValue;
use Civi\Test;
use Civi\Test\CiviEnvBuilder;
use Civi\Test\HeadlessInterface;
use PHPUnit\Framework\TestCase;

/**
 * @group headless
 */
class ViewTest extends TestCase implements HeadlessInterface {

  public function setUpHeadless(): CiviEnvBuilder {
    return Test::headless()
      ->installMe(__DIR__)
      ->apply();
  }

  public function tearDown(): void {
    EckEntityType::delete(FALSE)
      ->addWhere('name', '=', 'Test_View_Type')
      ->execute();
    $_GET = $_REQUEST = [];
    parent::tearDown();
  }

  /**
   * @covers \CRM_Eck_Page_Entity_View::run
   */
  public function testOptionLabels(): void {
    EckEntityType::create(FALSE)
      ->addValue('label', 'Test View Type')
      ->addValue('in_recent', FALSE)
      ->addValue('has_subtypes', TRUE)
      ->execute();
    OptionValue::create(FALSE)
      ->addValue('option_group_id:name', 'eck_sub_types')
      ->addValue('grouping', 'Test_View_Type')
      ->addValue('name', 'one')
      ->addValue('label', 'One')
      ->execute();
    $customGroup = CustomGroup::create(FALSE)
      ->addValue('title', 'View Fields')
      ->addValue('extends', 'Eck_Test_View_Type')
      ->execute()
      ->single();
    CustomField::save(FALSE)
      ->addDefault('custom_group_id', $customGroup['id'])
      ->addDefault('html_type', 'Select')
      // Values that differ from the IDs of core's first option values.
      ->addDefault('option_values', ['11' => 'Rating one', '12' => 'Rating two', '13' => 'Rating three'])
      ->addRecord(['label' => 'Single', 'data_type' => 'Int'])
      ->addRecord(['label' => 'Multiple', 'data_type' => 'String', 'serialize' => 1])
      ->execute();
    $entity = civicrm_api4('Eck_Test_View_Type', 'create', [
      'checkPermissions' => FALSE,
      'values' => [
        'title' => 'Test',
        'subtype:name' => 'one',
        'View_Fields.Single' => 12,
        'View_Fields.Multiple' => ['11', '13'],
      ],
    ])->single();

    $_GET = $_REQUEST = ['type' => 'Test_View_Type', 'id' => $entity['id'], 'reset' => 1];
    ob_start();
    try {
      (new \CRM_Eck_Page_Entity_View())->run();
    }
    finally {
      $html = (string) ob_get_clean();
    }
    self::assertStringContainsString('Rating two', $html);
    self::assertStringContainsString('Rating one, Rating three', $html);
  }

}
