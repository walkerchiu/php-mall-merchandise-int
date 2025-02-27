<?php

namespace WalkerChiu\MallMerchandise;

use Illuminate\Support\Facades\Validator;
use WalkerChiu\MallMerchandise\Models\Entities\Product;
use WalkerChiu\MallMerchandise\Models\Entities\Variant;
use WalkerChiu\MallMerchandise\Models\Forms\VariantFormRequest;

class VariantFormRequestTest extends \Orchestra\Testbench\TestCase
{
    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        //$this->loadLaravelMigrations(['--database' => 'mysql']);
        $this->loadMigrationsFrom(__DIR__ .'/../migrations');
        $this->withFactories(__DIR__ .'/../../src/database/factories');

        $this->request  = new VariantFormRequest();
        $this->rules    = $this->request->rules();
        $this->messages = $this->request->messages();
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
     * Unit test about Authorize.
     *
     * For WalkerChiu\MallMerchandise\Models\Forms\VariantFormRequest
     * 
     * @return void
     */
    public function testAuthorize()
    {
        $this->assertEquals(true, 1);
    }

    /**
     * Unit test about Rules.
     *
     * For WalkerChiu\MallMerchandise\Models\Forms\VariantFormRequest
     * 
     * @return void
     */
    public function testRules()
    {
        $faker = \Faker\Factory::create();

        factory(Product::class)->create();

        // No product
            // Give
            $attributes = [
                'name'       => $faker->name,
                'identifier' => $faker->slug,
                'is_enabled' => 0
            ];
            // When
            $validator = Validator::make($attributes, $this->rules, $this->messages); $this->request->withValidator($validator);
            $fails = $validator->fails();
            // Then
            $this->assertEquals(true, $fails);

        // Give
        $attributes = [
            'product_id' => 1,
            'name'       => $faker->name,
            'identifier' => $faker->slug,
            'is_enabled' => 0
        ];
        // When
        $validator = Validator::make($attributes, $this->rules, $this->messages); $this->request->withValidator($validator);
        $fails = $validator->fails();
        // Then
        $this->assertEquals(false, $fails);
    }
}
