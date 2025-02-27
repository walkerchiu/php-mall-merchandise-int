<?php

namespace WalkerChiu\MallMerchandise;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use WalkerChiu\MallMerchandise\Models\Entities\Product;
use WalkerChiu\MallMerchandise\Models\Entities\Variant;
use WalkerChiu\MallMerchandise\Models\Entities\VariantLang;
use WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository;

class VariantRepositoryTest extends \Orchestra\Testbench\TestCase
{
    use RefreshDatabase;

    protected $repository;

    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->loadMigrationsFrom(__DIR__ .'/../migrations');
        $this->withFactories(__DIR__ .'/../../src/database/factories');
        $this->withFactories(__DIR__ .'/../../../php-morph-image/src/database/factories');

        $this->repository = $this->app->make(VariantRepository::class);
    }

    /**
     * To load your package service provider, override the getPackageProviders.
     *
     * @param \Illuminate\Foundation\Application  $app
     * @return Array
     */
    protected function getPackageProviders($app)
    {
        return [\WalkerChiu\Core\CoreServiceProvider::class,
                \WalkerChiu\MallMerchandise\MallMerchandiseServiceProvider::class,
                \WalkerChiu\MorphImage\MorphImageServiceProvider::class,
                \WalkerChiu\MorphTag\MorphTagServiceProvider::class];
    }

    /**
     * Define environment setup.
     *
     * @param \Illuminate\Foundation\Application  $app
     * @return void
     */
    protected function getEnvironmentSetUp($app)
    {
    }

    /**
     * A basic functional test on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\Repository
     *
     * @return void
     */
    public function testVariantRepository()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        $faker = \Faker\Factory::create();
        $db_product = factory(Product::class)->create(['is_enabled' => 1]);

        // Give
        for ($i=1; $i<=3; $i++)
            $this->repository->save([
                'product_id' => $db_product->id,
                'serial'     => $faker->isbn10,
                'identifier' => $faker->slug,
                'order'      => $faker->randomNumber
            ]);

        // Get and Count records after creation
            // When
            $records = $this->repository->get();
            $count   = $this->repository->count();
            // Then
            $this->assertCount(3, $records);
            $this->assertEquals(3, $count);

        // Find someone
            // When
            $record = $this->repository->find(1);
            // Then
            $this->assertNotNull($record);

            // When
            $record = $this->repository->find(4);
            // Then
            $this->assertNull($record);

        // Delete someone
            // When
            $this->repository->deleteByIds([1]);
            $count = $this->repository->count();
            // Then
            $this->assertEquals(2, $count);

            // When
            $this->repository->deleteByExceptIds([3]);
            $count = $this->repository->count();
            $record = $this->repository->find(3);
            // Then
            $this->assertEquals(1, $count);
            $this->assertNotNull($record);

            // When
            $count = $this->repository->where('id', '>', 0)->count();
            // Then
            $this->assertEquals(1, $count);

            // When
            $count = $this->repository->whereWithTrashed('id', '>', 0)->count();
            // Then
            $this->assertEquals(3, $count);

            // When
            $count = $this->repository->whereOnlyTrashed('id', '>', 0)->count();
            // Then
            $this->assertEquals(2, $count);

        // Force delete someone
            // When
            $this->repository->forcedeleteByIds([3]);
            $records = $this->repository->get();
            // Then
            $this->assertCount(0, $records);

        // Restore records
            // When
            $this->repository->restoreByIds([1, 2]);
            $count = $this->repository->count();
            // Then
            $this->assertEquals(2, $count);
    }

    /**
     * Unit test about Lang creation on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\RepositoryTrait
     *     WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository
     * 
     * @return void
     */
    public function testcreateLangWithoutCheck()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        // Give
        $db_product = factory(Product::class)->create();
        $db_catalog = factory(Variant::class)->create(['product_id' => $db_product->id]);

        // Find record
            // When
            $record = $this->repository->find(1);
            // Then
            $this->assertNotNull($db_catalog);

        // Create Lang
            // When
            $lang = $this->repository->createLangWithoutCheck(['morph_type' => get_class($db_catalog), 'morph_id' => $record->id, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hello']);
            // Then
            $this->assertInstanceOf(VariantLang::class, $lang);
    }

    /**
     * Unit test about Enable and Disable on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\RepositoryTrait
     *     WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository
     *
     * @return void
     */
    public function testEnableAndDisable()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        $faker = \Faker\Factory::create();

        // Give
        $db_product = factory(Product::class)->create();
        $db_morph_1 = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_2 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_3 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_4 = factory(Variant::class)->create(['product_id' => $db_product->id]);

        // Count records
            // When
            $count = $this->repository->count();
            $count_enabled = $this->repository->ofEnabled()->count();
            $count_disabled = $this->repository->ofDisabled()->count();
            // Then
            $this->assertEquals(4, $count);
            $this->assertEquals(1, $count_enabled);
            $this->assertEquals(3, $count_disabled);

        // Enable records
            // When
            $this->repository->whereToEnable('id', '>', 3);
            $count_enabled = $this->repository->ofEnabled()->count();
            $count_disabled = $this->repository->ofDisabled()->count();
            // Then
            $this->assertEquals(2, $count_enabled);
            $this->assertEquals(2, $count_disabled);

        // Disable records
            // When
            $this->repository->whereToDisable('id', '>', 0);
            $count_enabled = $this->repository->ofEnabled()->count();
            $count_disabled = $this->repository->ofDisabled()->count();
            // Then
            $this->assertEquals(0, $count_enabled);
            $this->assertEquals(4, $count_disabled);
    }

    /**
     * Unit test about Query List on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\RepositoryTrait
     *     WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository
     *
     * @return void
     */
    public function testQueryList()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        $faker = \Faker\Factory::create();

        // Give
        $db_product = factory(Product::class)->create();
        $db_morph_1 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_2 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_3 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_4 = factory(Variant::class)->create(['product_id' => $db_product->id]);

        // Get query
            // When
            sleep(1);
            $this->repository->find(3)->touch();
            $records = $this->repository->ofNormal()->get();
            // Then
            $this->assertCount(4, $records);

            // When
            $record = $records->first();
            // Then
            $this->assertArrayNotHasKey('deleted_at', $record->toArray());
            $this->assertEquals(3, $record->id);

        // Get query of trashed records
            // When
            $this->repository->deleteByIds([4]);
            $this->repository->deleteByIds([1]);
            $records = $this->repository->ofTrash()->get();
            // Then
            $this->assertCount(2, $records);

            // When
            $record = $records->first();
            // Then
            $this->assertArrayHasKey('deleted_at', $record);
            $this->assertEquals(1, $record->id);
    }

    /**
     * Unit test about FormTrait on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\RepositoryTrait
     *     WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository
     *     WalkerChiu\Core\Models\Forms\FormTrait
     *
     * @return void
     */
    public function testFormTrait()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        $faker = \Faker\Factory::create();

        // Name
            // Give
            $db_product = factory(Product::class)->create();
            $db_morph_1 = factory(Variant::class)->create(['product_id' => $db_product->id]);
            $db_morph_2 = factory(Variant::class)->create(['product_id' => $db_product->id]);
            $this->repository->createLangWithoutCheck(['morph_id' => 1, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hello']);
            $this->repository->createLangWithoutCheck(['morph_id' => 2, 'morph_type' => Variant::class, 'code' => 'zh_tw', 'key' => 'name', 'value' => '您好']);
            // When
            $result_1 = $this->repository->checkExistName('en_us', null, 'Hello');
            $result_2 = $this->repository->checkExistName('en_us', null, 'Hi');
            $result_3 = $this->repository->checkExistName('en_us', 1, 'Hello');
            $result_4 = $this->repository->checkExistName('en_us', 1, '您好');
            $result_5 = $this->repository->checkExistName('zh_tw', 1, '您好');
            $result_6 = $this->repository->checkExistNameOfEnabled('en_us', null, 'Hello');
            // Then
            $this->assertTrue($result_1);
            $this->assertTrue(!$result_2);
            $this->assertTrue(!$result_3);
            $this->assertTrue(!$result_4);
            $this->assertTrue($result_5);
            $this->assertTrue(!$result_6);

        // Serial, Identifier
            // Give
            $db_morph_3 = factory(Variant::class)->create(['product_id' => $db_product->id, 'serial' => '123', 'identifier' => 'A123']);
            $db_morph_4 = factory(Variant::class)->create(['product_id' => $db_product->id, 'serial' => '124', 'identifier' => 'A124']);
            $db_morph_5 = factory(Variant::class)->create(['product_id' => $db_product->id, 'serial' => '125', 'identifier' => 'A125', 'is_enabled' => 1]);
            // When
            $result_1 = $this->repository->checkExistSerial(null, '123');
            $result_2 = $this->repository->checkExistSerial(3, '123');
            $result_3 = $this->repository->checkExistSerial(3, '124');
            $result_4 = $this->repository->checkExistSerialOfEnabled(4, '124');
            $result_5 = $this->repository->checkExistSerialOfEnabled(4, '125');
            // Then
            $this->assertTrue($result_1);
            $this->assertTrue(!$result_2);
            $this->assertTrue($result_3);
            $this->assertTrue(!$result_4);
            $this->assertTrue($result_5);
            // When
            $result_1 = $this->repository->checkExistIdentifier(null, 'A123');
            $result_2 = $this->repository->checkExistIdentifier(3, 'A123');
            $result_3 = $this->repository->checkExistIdentifier(3, 'A124');
            $result_4 = $this->repository->checkExistIdentifierOfEnabled(4, 'A124');
            $result_5 = $this->repository->checkExistIdentifierOfEnabled(4, 'A125');
            // Then
            $this->assertTrue($result_1);
            $this->assertTrue(!$result_2);
            $this->assertTrue($result_3);
            $this->assertTrue(!$result_4);
            $this->assertTrue($result_5);
    }

    /**
     * Unit test about Auto Complete on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\RepositoryTrait
     *     WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository
     *
     * @return void
     */
    public function testAutoComplete()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        $faker = \Faker\Factory::create();

        // Give
        $db_product = factory(Product::class)->create();
        $db_morph_1 = factory(Variant::class)->create(['product_id' => $db_product->id, 'serial' => 'A123', 'is_enabled' => 1]);
        $db_morph_2 = factory(Variant::class)->create(['product_id' => $db_product->id, 'serial' => 'A124', 'is_enabled' => 1]);
        $this->repository->createLangWithoutCheck(['morph_id' => 1, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hello']);
        $this->repository->createLangWithoutCheck(['morph_id' => 1, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'description', 'value' => 'Good Morning!']);
        $this->repository->createLangWithoutCheck(['morph_id' => 1, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hello World']);
        $this->repository->createLangWithoutCheck(['morph_id' => 1, 'morph_type' => Variant::class, 'code' => 'zh_tw', 'key' => 'name', 'value' => '您好']);
        $this->repository->createLangWithoutCheck(['morph_id' => 1, 'morph_type' => Variant::class, 'code' => 'zh_tw', 'key' => 'name', 'value' => '早安']);
        $this->repository->createLangWithoutCheck(['morph_id' => 2, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Bye']);

        // List array by name of enabled records
            // When
            $records = $this->repository->autoCompleteNameOfEnabled('en_us', 'H');
            // Then
            $this->assertCount(1, $records);

            // When
            $records = $this->repository->autoCompleteNameOfEnabled('zh_tw', 'H');
            // Then
            $this->assertCount(0, $records);

        // List array by serial of enabled records
            // When
            $records = $this->repository->autoCompleteSerialOfEnabled('en_us', 'A');
            // Then
            $this->assertCount(2, $records);
    }

    /**
     * Unit test about List on VariantRepository.
     *
     * For WalkerChiu\Core\Models\Repositories\RepositoryTrait
     *     WalkerChiu\MallMerchandise\Models\Repositories\VariantRepository
     *
     * @return void
     */
    public function testList()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);
        Config::set('wk-mall-merchandise.output_format', 'array');

        $faker = \Faker\Factory::create();

        // When
        $records = $this->repository->list('en_us', [], true, null, null, true);
        // Then
        $this->assertTrue(is_array($records));
        $this->assertTrue(empty($records));

        // Give
        $db_product = factory(Product::class)->create();
        $db_morph_1  = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_2  = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_3  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_4  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_5  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_6  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_7  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_8  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_9  = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);
        $db_morph_10 = factory(Variant::class)->create(['product_id' => $db_product->id]);

        // Give
        $this->repository->createLangWithoutCheck(['morph_id' => 3, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hello']);
        $this->repository->createLangWithoutCheck(['morph_id' => 3, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'description', 'value' => 'Good Morning!']);
        $this->repository->createLangWithoutCheck(['morph_id' => 3, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hello World']);
        $this->repository->createLangWithoutCheck(['morph_id' => 3, 'morph_type' => Variant::class, 'code' => 'zh_tw', 'key' => 'name', 'value' => '您好']);
        $this->repository->createLangWithoutCheck(['morph_id' => 4, 'morph_type' => Variant::class, 'code' => 'en_us', 'key' => 'name', 'value' => 'Hi']);

        // When
        $records = $this->repository->list('en_us', [], true, null, null, true);
        // Then
        $this->assertCount(2, $records);

        // When
        $records_1 = $this->repository->list('en_us', ['name' => 'H']);
        $records_2 = $this->repository->list('en_us', ['name' => 'H', 'description' => 'G']);
        $records_3 = $this->repository->list('en_us', ['name' => 'Hi']);
        // Then
        $this->assertEquals(2, $records_1->count());
        $this->assertEquals(1, $records_2->count());
        $this->assertEquals(1, $records_3->count());
    }
}
