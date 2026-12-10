<?php

namespace Consulo\Tests;

use Drupal\Core\Site\Settings;

/**
 * Restricts ExistingSite tests to a disposable local Drupal database.
 */
trait IsolatedSiteTrait {

  /**
   * {@inheritdoc}
   */
  public function setupDrupal(): void {
    if (getenv('IS_DDEV_PROJECT') !== 'true' || $this->baseUrl !== 'http://web') {
      throw new \RuntimeException('Run ExistingSite tests inside the local fixture at http://web.');
    }
    parent::setupDrupal();
    if (Settings::get('consulo_existing_site_tests') !== TRUE) {
      throw new \RuntimeException('Enable consulo_existing_site_tests on a disposable database before running these tests.');
    }
  }

}
