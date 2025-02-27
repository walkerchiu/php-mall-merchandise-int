<?php

namespace WalkerChiu\MallMerchandise;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use WalkerChiu\MallMerchandise\Models\Entities\Product;
use WalkerChiu\MallMerchandise\Models\Entities\Variant;
use WalkerChiu\MallMerchandise\Models\Entities\VariantLang;
use WalkerChiu\MorphImage\Models\Entities\Image;

class VariantTest extends \Orchestra\Testbench\TestCase
{
    use RefreshDatabase;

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
                \WalkerChiu\MorphImage\MorphImageServiceProvider::class];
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
     * A basic functional test on Variant.
     *
     * For WalkerChiu\MallMerchandise\Models\Entities\Variant
     * 
     * @return void
     */
    public function testVariant()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        // Give
        $db_product = factory(Product::class)->create(['is_enabled' => 1]);
        $db_morph_1 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_2 = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $db_morph_3 = factory(Variant::class)->create(['product_id' => $db_product->id, 'is_enabled' => 1]);

        // Get records after creation
            // When
            $records = Variant::all();
            // Then
            $this->assertCount(3, $records);

        // Delete someone
            // When
            $db_morph_2->delete();
            $records = Variant::all();
            // Then
            $this->assertCount(2, $records);

        // Resotre someone
            // When
            Variant::withTrashed()
                   ->find($db_morph_2->id)
                   ->restore();
            $record_2 = Variant::find($db_morph_2->id);
            $records = Variant::all();
            // Then
            $this->assertNotNull($record_2);
            $this->assertCount(3, $records);

        // Return Lang class
            // When
            $class = $record_2->lang();
            // Then
            $this->assertEquals($class, VariantLang::class);

        // Scope query on enabled records
            // When
            $records = Variant::ofEnabled()
                              ->get();
            // Then
            $this->assertCount(1, $records);

        // Scope query on disabled records
            // When
            $records = Variant::ofDisabled()
                              ->get();
            // Then
            $this->assertCount(2, $records);
    }

    /**
     * Unit test on Relations about images.
     *
     * For WalkerChiu\MallMerchandise\Models\Entities\Variant
     * 
     * @return void
     */
    public function testRelationOfImages()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        // Give
        $db_product = factory(Product::class)->create(['is_enabled' => 1]);
        $db_cataog = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $image  = factory(Image::class)->create([
            'morph_type' => Variant::class,
            'morph_id'   => $db_cataog->id,
        ]);

        // When
        $db_cataog->images()->save($image);
        $records = $db_cataog->images()->get();
        // Then
        $this->assertCount(1, $records);

        // When
        $morph_type = $records->first()->morph_type;
        // Then
        $this->assertEquals(Variant::class, $morph_type);
    }

    /**
     * Unit test on Relations of covers.
     *
     * For WalkerChiu\MallMerchandise\Models\Entities\Variant
     * 
     * @return void
     */
    public function testRelationOfCovers()
    {
        // Config
        Config::set('wk-core.onoff.core-lang_core', 0);
        Config::set('wk-mall-merchandise.onoff.core-lang_core', 0);
        Config::set('wk-core.lang_log', 1);
        Config::set('wk-mall-merchandise.lang_log', 1);
        Config::set('wk-core.soft_delete', 1);
        Config::set('wk-mall-merchandise.soft_delete', 1);

        // Give
        $db_product = factory(Product::class)->create(['is_enabled' => 1]);
        $db_cataog = factory(Variant::class)->create(['product_id' => $db_product->id]);
        $image_1 = factory(Image::class)->create([
            'morph_type' => Variant::class,
            'morph_id'   => $db_cataog->id,
            'type'       => 'cover',
        ]);
        $image_2 = factory(Image::class)->create([
            'morph_type' => Variant::class,
            'morph_id'   => $db_cataog->id,
            'type'       => 'cover',
        ]);
        $image_3 = factory(Image::class)->create([
            'morph_type' => Variant::class,
            'morph_id'   => $db_cataog->id,
        ]);

        // When
        $db_cataog->images()->save($image_1);
        $db_cataog->images()->save($image_2);
        $db_cataog->images()->save($image_3);
        $count_images = $db_cataog->images()->count();
        $count_covers = $db_cataog->covers()->count();
        // Then
        $this->assertInstanceOf(Variant::class, $image_1->morph);
        $this->assertEquals(3, $count_images);
        $this->assertEquals(2, $count_covers);
    }
}
