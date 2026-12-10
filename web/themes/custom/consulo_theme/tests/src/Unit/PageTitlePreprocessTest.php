<?php

namespace Drupal\Tests\consulo_theme\Unit;

use Drupal\Core\DependencyInjection\ContainerBuilder;
use Drupal\Core\Field\EntityReferenceFieldItemList;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\file\FileInterface;
use Drupal\node\NodeInterface;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the page title's optional header image.
 */
#[Group('consulo_theme')]
final class PageTitlePreprocessTest extends UnitTestCase {

  /**
   * Tests that a populated image field provides a relative header image URL.
   */
  public function testImageUrl(): void {
    $file = $this->createMock(FileInterface::class);
    $file->method('getFileUri')->willReturn('public://header.jpg');

    $generator = $this->createMock(FileUrlGeneratorInterface::class);
    $generator->expects($this->once())
      ->method('generateString')
      ->with('public://header.jpg')
      ->willReturn('/sites/default/files/header.jpg');

    $variables = ['plugin_id' => 'page_title_block'];
    $this->setPageTitleServices($file, $generator);
    consulo_theme_preprocess_block($variables);

    $this->assertSame('/sites/default/files/header.jpg', $variables['headerImage']);
  }

  /**
   * Tests that an empty or broken image reference leaves the title alone.
   */
  public function testMissingImage(): void {
    $generator = $this->createMock(FileUrlGeneratorInterface::class);
    $generator->expects($this->never())->method('generateString');

    $variables = ['plugin_id' => 'page_title_block'];
    $this->setPageTitleServices(NULL, $generator);
    consulo_theme_preprocess_block($variables);

    $this->assertArrayNotHasKey('headerImage', $variables);
  }

  /**
   * Sets up a route whose node has an optional image reference.
   */
  private function setPageTitleServices(?FileInterface $file, FileUrlGeneratorInterface $generator): void {
    require_once dirname(__DIR__, 3) . '/consulo_theme.theme';

    $field = $this->createMock(EntityReferenceFieldItemList::class);
    $field->method('__get')->with('entity')->willReturn($file);

    $node = $this->createMock(NodeInterface::class);
    $node->method('hasField')->with('field_image')->willReturn(TRUE);
    $node->method('get')->with('field_image')->willReturn($field);

    $routeMatch = $this->createMock(RouteMatchInterface::class);
    $routeMatch->method('getParameter')->with('node')->willReturn($node);

    $container = new ContainerBuilder();
    $container->set('current_route_match', $routeMatch);
    $container->set('file_url_generator', $generator);
    \Drupal::setContainer($container);
  }

}
