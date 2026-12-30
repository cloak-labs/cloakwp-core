<?php

declare(strict_types=1);

namespace CloakWP\Core\Tests;

use CloakWP\Core\Content\ContentModel;
use CloakWP\Core\Content\ContentType;
use CloakWP\Core\Content\Taxonomy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ContentModelMultisiteTest extends TestCase
{
  protected function setUp(): void
  {
    ContentModel::resetInstances();
  }

  public function testContentModelsAreScopedBySiteId(): void
  {
    $siteOne = ContentModel::forSite(1);
    $siteTwo = ContentModel::forSite(2);

    $this->assertSame($siteOne, ContentModel::forSite(1));
    $this->assertSame($siteTwo, ContentModel::forSite(2));
    $this->assertNotSame($siteOne, $siteTwo);
  }

  public function testInlineBuildersRegisterBySlugAndAmbiguousClassesDoNotResolve(): void
  {
    $model = ContentModel::forSite(1);
    $event = ContentType::make('event');
    $region = Taxonomy::make('region');
    $model->registerTypes([$event, $event])->registerTaxonomies([$region, $region]);
    $this->assertSame($event, $model->getType(ContentType::class));
    $model->registerTypes([ContentType::make('project')])->registerTaxonomies([Taxonomy::make('topic')]);
    $this->assertCount(2, $model->getTypes());
    $this->assertCount(2, $model->getTaxonomies());
    $this->assertSame($event, $model->getType('event'));
    $this->assertSame($region, $model->getTaxonomy('region'));
    $this->assertNull($model->getType(ContentType::class));
    $this->assertNull($model->getTaxonomy(Taxonomy::class));
    $this->expectException(InvalidArgumentException::class);
    $model->registerTypes([new class extends ContentType { public function getSlug(): string { return 'event'; } }]);
  }

  public function testDraftPathDoesNotReplaceTheCurrentLoopPost(): void
  {
    WpStubs::$posts[99] = (object) ['post_status' => 'draft', 'post_name' => 'team'];
    $original = $GLOBALS['post'] = (object) ['ID' => 7];
    try {
      self::assertSame('/team/', \CloakWP\Core\Utils::getPostPathname(99));
      self::assertSame($original, $GLOBALS['post']);
      unset($GLOBALS['post']);
      \CloakWP\Core\Utils::getPostPathname(99);
      self::assertArrayNotHasKey('post', $GLOBALS);
    } finally {
      unset($GLOBALS['post'], WpStubs::$posts[99]);
    }
  }

  public function testSiteIdsMustBePositive(): void
  {
    $this->expectException(InvalidArgumentException::class);

    ContentModel::forSite(0);
  }
}
