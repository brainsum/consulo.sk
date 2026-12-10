<?php

namespace Consulo\Tests\ExistingSite;

use Consulo\Tests\IsolatedSiteTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use weitzman\DrupalTestTraits\ExistingSiteBase;

/**
 * Checks node creation routes against the installed roles and permissions.
 */
#[Group('consulo')]
final class NodeCreationAccessTest extends ExistingSiteBase {

  use IsolatedSiteTrait;

  /**
   * Checks each role's access to the page, partner, and quote forms.
   */
  #[DataProvider('roleAccess')]
  public function testNodeCreationAccess(?string $role, array $statuses): void {
    if ($role !== NULL) {
      $roles = $role === 'authenticated' ? [] : [$role];
      $this->drupalLogin($this->createUser([], NULL, FALSE, ['roles' => $roles]));
    }

    foreach ($statuses as $type => $status) {
      $this->drupalGet('node/add/' . $type);
      $this->assertSession()->statusCodeEquals($status);
      if ($status === 200) {
        $this->assertSession()->fieldExists('title[0][value]');
      }
    }
  }

  /**
   * Provides the configured access matrix for content creation.
   */
  public static function roleAccess(): array {
    return [
      'anonymous' => [NULL, ['page' => 403, 'partner' => 403, 'partner_quote' => 403]],
      'authenticated' => ['authenticated', ['page' => 403, 'partner' => 403, 'partner_quote' => 403]],
      'content manager' => ['content_manager', ['page' => 403, 'partner' => 200, 'partner_quote' => 200]],
      'administrator' => ['administrator', ['page' => 200, 'partner' => 200, 'partner_quote' => 200]],
    ];
  }

}
