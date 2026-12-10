<?php

namespace Consulo\Tests\ExistingSiteJavascript;

use Consulo\Tests\IsolatedSiteTrait;
use Drupal\FunctionalJavascriptTests\JSWebAssert;
use Drupal\node\NodeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteSelenium2DriverTestBase;

/**
 * Exercises the JavaScript-enabled content forms for site roles.
 */
#[Group('consulo')]
final class NodeCreationTest extends ExistingSiteSelenium2DriverTestBase {

  use IsolatedSiteTrait;

  /**
   * Saves a node through the browser and verifies its author and type.
   */
  #[DataProvider('creatableNodes')]
  public function testCreateNode(string $role, string $type, array $fields): void {
    $author = $this->createUser([], NULL, FALSE, ['roles' => [$role]]);
    $this->drupalLogin($author);
    $this->drupalGet('node/add/' . $type);

    $title = 'Consulo test ' . $this->randomMachineName();
    $page = $this->getSession()->getPage();
    $page->fillField('title[0][value]', $title);
    foreach ($fields as $field => $value) {
      $page->fillField($field, $value);
    }

    /** @var JSWebAssert $assert */
    $assert = $this->assertSession();
    $save = $assert->waitForElementVisible('css', '[data-gin-sticky-form-selector="edit-submit"]');
    $this->assertNotNull($save, 'Gin displays the sticky Save button.');

    try {
      $save->click();
      $this->assertTrue($assert->waitForElementRemoved('css', 'form.node-form'), 'Saving leaves the node creation form.');
    }
    finally {
      $nodes = \Drupal::entityTypeManager()->getStorage('node')->loadByProperties([
        'title' => $title,
        'type' => $type,
        'uid' => $author->id(),
      ]);
      foreach ($nodes as $node) {
        $this->markEntityForCleanup($node);
      }
    }

    $this->assertCount(1, $nodes, 'The form created one node with the expected author and type.');
    $node = reset($nodes);
    $this->assertInstanceOf(NodeInterface::class, $node);
    $this->assertSession()->addressEquals($node->toUrl()->toString());
  }

  /**
   * Provides nodes created through the browser, including required fields.
   */
  public static function creatableNodes(): array {
    return [
      'content manager creates a partner quote' => [
        'content_manager',
        'partner_quote',
        ['field_quote_text[0][value]' => 'A test partner quote.'],
      ],
      'administrator creates a basic page' => ['administrator', 'page', []],
    ];
  }

}
